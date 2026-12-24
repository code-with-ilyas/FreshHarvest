<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Support\ActivityLogger;
use App\Support\PublicImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Employees (Phase 9): profiles, attendance, advances, salary payments. */
class EmployeeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search',''));
        $employees = Employee::query()
            ->when($search!=='', fn($q)=>$q->where(fn($w)=>$w->where('name','like',"%{$search}%")->orWhere('phone','like',"%{$search}%")->orWhere('designation','like',"%{$search}%")->orWhere('cnic','like',"%{$search}%")))
            ->orderBy('name')->paginate(100)->withQueryString();
        $stats = [
            'active' => Employee::where('is_active',true)->count(),
            'monthlyPayroll' => (float) Employee::where('is_active',true)->sum('salary'),
            'presentToday' => Attendance::whereDate('attendance_date',today())->where('status','present')->count(),
        ];
        if ($request->ajax()) return response()->json(['html'=>view('admin.employees._table',compact('employees'))->render()]);
        return view('admin.employees.index',compact('employees','search','stats'));
    }
    public function create(): View { return view('admin.employees.form',['employee'=>new Employee(['is_active'=>true])]); }
    public function store(Request $request): RedirectResponse
    {
        $data=$this->validated($request);
        $employee=Employee::create($data);
        $this->handlePhoto($request,$employee);
        return redirect()->route('admin.employees.index')->with('success','Employee created.');
    }
    public function show(Request $request, Employee $employee): View
    {
        $month = $request->query('month', now()->format('Y-m'));
        $summary = $this->attendanceSummary($employee,$month);
        $payments = $employee->salaryPayments()->latest('payment_date')->latest('id')->paginate(100)->withQueryString();
        $attendances = $employee->attendances()->where('attendance_date','like',$month.'%')->orderByDesc('attendance_date')->paginate(100,['*'],'att_page')->withQueryString();
        return view('admin.employees.show',compact('employee','month','summary','payments','attendances'));
    }
    public function edit(Employee $employee): View { return view('admin.employees.form',compact('employee')); }
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validated($request,$employee));
        $this->handlePhoto($request,$employee);
        return redirect()->route('admin.employees.index')->with('success','Employee updated.');
    }
    public function toggleActive(Employee $employee): RedirectResponse
    {
        $employee->update(['is_active'=>!$employee->is_active]);
        return back()->with('success',$employee->is_active?'Employee activated.':'Employee deactivated.');
    }
    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->salaryPayments()->exists() || $employee->attendances()->exists()) {
            return back()->with('error','Employee has attendance/salary history — deactivate instead of deleting.');
        }
        PublicImage::delete($employee->photo);
        $employee->delete();
        return redirect()->route('admin.employees.index')->with('success','Employee deleted.');
    }
    public function attendance(Request $request): View
    {
        $date = $request->query('date', today()->toDateString());
        $employees = Employee::where('is_active',true)->orderBy('name')->get();
        $records = Attendance::whereDate('attendance_date',$date)->get()->keyBy('employee_id');
        $month = Carbon::parse($date)->format('Y-m');
        $summaries = $employees->map(fn($e)=>['employee'=>$e]+$this->attendanceSummary($e,$month));
        return view('admin.employees.attendance',compact('date','employees','records','month','summaries'));
    }
    public function storeAttendance(Request $request): RedirectResponse
    {
        $data=$request->validate([
            'attendance_date'=>['required','date'],
            'status'=>['required','array'],
            'status.*'=>['required',Rule::in(['present','absent','half_day','leave'])],
        ]);
        DB::transaction(function() use($data){
            foreach($data['status'] as $employeeId=>$status){
                if(!Employee::whereKey($employeeId)->exists()) continue;
                $record = Attendance::where('employee_id',$employeeId)
                    ->whereDate('attendance_date',$data['attendance_date'])->first();
                if ($record) { $record->update(['status'=>$status]); }
                else { Attendance::create(['employee_id'=>$employeeId,'attendance_date'=>$data['attendance_date'],'status'=>$status]); }
            }
        });
        return redirect()->route('admin.employees.attendance',['date'=>$data['attendance_date']])->with('success','Attendance saved.');
    }
    public function storeAdvance(Request $request, Employee $employee): RedirectResponse
    {
        $data=$request->validate([
            'amount'=>['required','numeric','min:0.01'],
            'payment_date'=>['required','date'],
            'method'=>['required',Rule::in(['cash','bank','jazzcash','easypaisa'])],
            'notes'=>['nullable','string','max:255'],
        ]);
        SalaryPayment::create([
            'employee_id'=>$employee->id,'type'=>'advance',
            'month'=>Carbon::parse($data['payment_date'])->format('Y-m'),
            'basic_salary'=>0,'advance_amount'=>$data['amount'],'deduction_amount'=>0,
            'net_paid'=>$data['amount'],'payment_date'=>$data['payment_date'],
            'method'=>$data['method'],'notes'=>$data['notes']??null,'created_by'=>$request->user()->id,
        ]);
        ActivityLogger::log('employee.advance','Advance recorded for '.$employee->name.'.',$employee);
        return back()->with('success','Advance recorded.');
    }
    public function storeSalary(Request $request, Employee $employee): RedirectResponse
    {
        $data=$request->validate([
            'month'=>['required','regex:/^\d{4}-\d{2}$/'],
            'gross'=>['nullable','numeric','min:0'],
            'deduction_amount'=>['nullable','numeric','min:0'],
            'payment_date'=>['required','date'],
            'method'=>['required',Rule::in(['cash','bank','jazzcash','easypaisa'])],
            'notes'=>['nullable','string','max:255'],
        ]);
        if (SalaryPayment::where('employee_id',$employee->id)->where('type','salary')->where('month',$data['month'])->exists()) {
            return back()->with('error','Salary for '.$data['month'].' is already paid to this employee.');
        }
        $gross = round((float)($data['gross'] ?? $employee->salary),2);
        $deduction = round((float)($data['deduction_amount'] ?? 0),2);
        $advanceDeducted = min($employee->outstandingAdvance(), max(0,$gross-$deduction));
        $net = round($gross - $advanceDeducted - $deduction,2);
        if ($net < 0) return back()->with('error','Deductions are more than gross salary.');
        SalaryPayment::create([
            'employee_id'=>$employee->id,'type'=>'salary','month'=>$data['month'],
            'basic_salary'=>$gross,'advance_amount'=>$advanceDeducted,'deduction_amount'=>$deduction,
            'net_paid'=>$net,'payment_date'=>$data['payment_date'],'method'=>$data['method'],
            'notes'=>$data['notes']??null,'created_by'=>$request->user()->id,
        ]);
        ActivityLogger::log('employee.salary','Salary paid to '.$employee->name.' for '.$data['month'].'.',$employee);
        return back()->with('success','Salary paid: net Rs '.number_format($net,2).' (advance deducted Rs '.number_format($advanceDeducted,2).').');
    }
    private function attendanceSummary(Employee $employee,string $month): array
    {
        $rows=$employee->attendances()->where('attendance_date','like',$month.'%')->get();
        return [
            'present'=>$rows->where('status','present')->count(),
            'absent'=>$rows->where('status','absent')->count(),
            'half_day'=>$rows->where('status','half_day')->count(),
            'leave'=>$rows->where('status','leave')->count(),
        ];
    }
    private function validated(Request $request, ?Employee $employee=null): array
    {
        $data=$request->validate([
            'name'=>['required','string','max:120'],
            'phone'=>['nullable','string','max:30'],
            'email'=>['nullable','email','max:120'],
            'cnic'=>['nullable','string','max:20',Rule::unique('employees','cnic')->ignore($employee?->id)->whereNull('deleted_at')],
            'designation'=>['nullable','string','max:80'],
            'joining_date'=>['nullable','date'],
            'salary'=>['nullable','numeric','min:0'],
            'address'=>['nullable','string','max:500'],
            'is_active'=>['nullable','boolean'],
            'photo'=>['nullable','image','mimes:png,jpg,jpeg,webp','max:5120'],
            'remove_photo'=>['nullable','boolean'],
        ]);
        unset($data['photo'],$data['remove_photo']);
        $data['salary']=$data['salary']??0;
        $data['is_active']=$request->boolean('is_active',true);
        return $data;
    }
    private function handlePhoto(Request $request, Employee $employee): void
    {
        if($request->hasFile('photo')){
            $old=$employee->photo;
            $employee->update(['photo'=>PublicImage::store($request->file('photo'),'employees','employee-'.$employee->id,'photo')]);
            PublicImage::delete($old);
        } elseif($request->boolean('remove_photo')){
            PublicImage::delete($employee->photo);
            $employee->update(['photo'=>null]);
        }
    }
}

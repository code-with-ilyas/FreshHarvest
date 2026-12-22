<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900">{{ $employee->exists?'Edit':'Add' }} Employee</h2><p class="text-xs text-slate-500">Staff profile details</p></div></x-slot>
<div class="max-w-3xl mx-auto"><form method="POST" enctype="multipart/form-data" action="{{ $employee->exists?route('admin.employees.update',$employee):route('admin.employees.store') }}" class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-4">
@csrf @if($employee->exists)@method('PUT')@endif
<div class="flex items-center gap-4">
@if($employee->photoUrl())<img src="{{ $employee->photoUrl() }}" class="h-20 w-20 rounded-2xl object-cover" alt="">@else<span class="h-20 w-20 rounded-2xl bg-brand-100 text-brand-800 flex items-center justify-center text-2xl font-bold">{{ strtoupper(substr($employee->name ?: 'E',0,1)) }}</span>@endif
<div class="flex-1"><label class="block text-sm font-semibold text-slate-700">Photo</label><input type="file" name="photo" accept="image/*" class="mt-1 w-full text-sm">
@if($employee->photo)<label class="mt-2 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-brand-600"> Remove photo</label>@endif
<x-input-error :messages="$errors->get('photo')" class="mt-1"/></div></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
@foreach([['name','Full Name','text',true],['phone','Phone','text',false],['email','Email','email',false],['cnic','CNIC','text',false],['designation','Designation','text',false],['joining_date','Joining Date','date',false],['salary','Monthly Salary (Rs)','number',false]] as [$field,$label,$type,$req])
<div><label class="block text-sm font-semibold text-slate-700">{{ $label }}</label>
<input type="{{ $type }}" name="{{ $field }}" @if($type==='number') step="0.01" min="0" @endif value="{{ old($field,$field==='joining_date'?optional($employee->joining_date)->toDateString():$employee->$field) }}" @if($req) required @endif class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
<x-input-error :messages="$errors->get($field)" class="mt-1"/></div>
@endforeach
<div class="sm:col-span-2"><label class="block text-sm font-semibold text-slate-700">Address</label><textarea name="address" rows="2" class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('address',$employee->address) }}</textarea></div>
</div>
<label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$employee->is_active)) class="rounded border-slate-300 text-brand-600"> Active employee</label>
<div class="flex gap-2 flex-nowrap"><button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">{{ $employee->exists?'Update':'Save' }} Employee</button>
<a href="{{ route('admin.employees.index') }}" class="rounded-lg ring-1 ring-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 whitespace-nowrap">Cancel</a></div>
</form></div></x-app-layout>

<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900 leading-tight">Employees</h2><p class="text-xs text-slate-500">Staff profiles, attendance and salaries</p></div></x-slot>
<div class="max-w-7xl mx-auto space-y-4">
<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
@foreach([['Active Employees',$stats['active']],['Monthly Payroll','Rs '.number_format($stats['monthlyPayroll'],2)],['Present Today',$stats['presentToday']]] as [$label,$value])
<div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-4"><p class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</p><p class="text-2xl font-bold text-navy-900 mt-1">{{ $value }}</p></div>
@endforeach</section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
<h3 class="font-bold text-navy-900 flex-1">Employees</h3>
<input id="employee-search" type="search" value="{{ $search }}" placeholder="Search name, phone, CNIC…" class="w-64 max-w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
<a href="{{ route('admin.employees.attendance') }}" class="rounded-lg bg-navy-900 px-3.5 py-2 text-sm font-semibold text-white whitespace-nowrap">Attendance</a>
@can('employees.create')<a href="{{ route('admin.employees.create') }}" class="rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">+ Add Employee</a>@endcan
</div>
<div id="employees-table">@include('admin.employees._table')</div>
</section></div>
<script>(function(){const input=document.getElementById('employee-search'),target=document.getElementById('employees-table');let t;
function load(url){fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(d=>{target.innerHTML=d.html;bind();}).catch(()=>{});}
function bind(){target.querySelectorAll('nav a[href]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();load(a.href);}));}
input.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>{const u=new URL('{{ route('admin.employees.index') }}',location.origin);if(input.value.trim())u.searchParams.set('search',input.value.trim());load(u);},300);});bind();})();</script>
</x-app-layout>

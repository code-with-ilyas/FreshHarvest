<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900">Activity Log</h2><p class="text-xs text-slate-500">Audit trail of important actions</p></div></x-slot>
<div class="max-w-7xl mx-auto"><section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
<div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3"><h3 class="font-bold text-navy-900 flex-1">Activity Log</h3>
<input id="activity-search" type="search" value="{{ $search }}" placeholder="Search action, user…" class="w-64 max-w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></div>
<div id="activity-table">@include('admin.activity._table')</div></section></div>
<script>(function(){const input=document.getElementById('activity-search'),target=document.getElementById('activity-table');let t;
function load(url){fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(r=>r.json()).then(d=>{target.innerHTML=d.html;bind();}).catch(()=>{});}
function bind(){target.querySelectorAll('nav a[href]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();load(a.href);}));}
input.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>{const u=new URL('{{ route('admin.activity.index') }}',location.origin);if(input.value.trim())u.searchParams.set('search',input.value.trim());load(u);},300);});bind();})();</script>
</x-app-layout>

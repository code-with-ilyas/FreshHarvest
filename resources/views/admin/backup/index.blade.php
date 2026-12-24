<x-app-layout>
<x-slot name="header"><div><h2 class="font-bold text-lg text-navy-900 whitespace-nowrap">Backup</h2><p class="text-xs text-slate-500 whitespace-nowrap">Database backup download aur restore</p></div></x-slot>
<div class="max-w-3xl mx-auto space-y-4">
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-5">
<h3 class="font-bold text-navy-900 whitespace-nowrap">Download Backup</h3>
<p class="mt-1 text-sm text-slate-500">Poori database ki JSON backup file download karen. Regular backup lazmi rakhen.</p>
<a href="{{ route('admin.backup.download') }}" class="mt-4 inline-flex rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-bold text-white whitespace-nowrap hover:bg-brand-700">Download Backup</a>
</section>
<section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-5">
<h3 class="font-bold text-navy-900 whitespace-nowrap">Restore Backup</h3>
<p class="mt-1 text-sm text-slate-500">Restore current data replace kar dega — pehle server par safety backup save hota hai. Confirm ke liye RESTORE likhen aur apna password dein.</p>
<form method="POST" action="{{ route('admin.backup.restore') }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
@csrf
<div><label class="text-sm font-semibold whitespace-nowrap">Backup file (.json)</label><input type="file" name="backup_file" accept=".json,application/json" required class="mt-1 w-full text-sm"></div>
<div><label class="text-sm font-semibold whitespace-nowrap">Type RESTORE</label><input name="confirm" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<div><label class="text-sm font-semibold whitespace-nowrap">Password</label><input type="password" name="password" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
<button class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white whitespace-nowrap hover:bg-red-700">Restore</button>
</form></section></div></x-app-layout>

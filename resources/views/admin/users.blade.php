@extends('layouts.app')

@section('title', 'Pengguna & Role — CargoTrace')
@section('page-title', 'Manajemen Pengguna & Hak Akses (RBAC)')
@section('page-subtitle', 'Kelola peran Administrator, Operator Logistik, dan Pelanggan')

@section('content')
<div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5 text-left">Pengguna</th>
                    <th class="px-5 py-3.5 text-left">Perusahaan / Negara</th>
                    <th class="px-5 py-3.5 text-left">Pengiriman</th>
                    <th class="px-5 py-3.5 text-left">Role &amp; Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $user)
                    <tr>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                            <p class="text-xs font-mono text-slate-500">{{ $user->email }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">
                            {{ $user->company ?? '-' }} &bull; {{ $user->country ?? '-' }}
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs">{{ $user->shipments_count }}</td>
                        <td class="px-5 py-3.5">
                            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                    <option value="operator" @selected($user->role === 'operator')>Operator</option>
                                    <option value="customer" @selected($user->role === 'customer')>Pelanggan</option>
                                </select>
                                <select name="is_active" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <option value="1" @selected($user->is_active)>Aktif</option>
                                    <option value="0" @selected(! $user->is_active)>Nonaktif</option>
                                </select>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-slate-200">{{ $users->links() }}</div>
</div>
@endsection

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ErafoneRepository;
use App\Services\ExcelExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    public function __construct(private ErafoneRepository $repository)
    {
    }

    public function index(): View
    {
        $users = $this->repository->listUsers();

        $totalUsers = count($users);
        $activeUsers = count(array_filter($users, fn (User $u): bool => $u->status === 'Aktif'));
        $storeLeaders = count(array_filter($users, fn (User $u): bool => $u->role === 'Store Leader'));
        $inactiveUsers = $totalUsers - $activeUsers;

        $serializedUsers = array_map(fn (User $u): array => [
            'nip' => $u->nip,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'branch' => $u->branch,
            'lastLogin' => $u->last_login ?: 'Belum login',
            'status' => $u->status,
        ], $users);

        return view('users.index', [
            'users' => $serializedUsers,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'storeLeaders' => $storeLeaders,
            'inactiveUsers' => $inactiveUsers,
            'roles' => User::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{2,31}$/'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'role' => ['required', Rule::in(User::ROLES)],
            'branch' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        try {
            $user = $this->repository->createUser($data, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('users.index')
                ->withErrors($e->errors())
                ->withInput($request->except('password'));
        } catch (Throwable $e) {
            report($e);
            return redirect()->route('users.index')
                ->with('error', 'Gagal terhubung ke layanan penyimpanan saat membuat user. Silakan coba lagi.')
                ->withInput($request->except('password'));
        }

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} ({$user->nip}) berhasil ditambahkan.");
    }

    public function update(Request $request, string $nip): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'role' => ['required', Rule::in(User::ROLES)],
            'branch' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
        ]);

        try {
            $user = $this->repository->updateUser($nip, $data, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('users.index')
                ->withErrors($e->errors())
                ->withInput($request->except('password'));
        } catch (Throwable $e) {
            report($e);
            return redirect()->route('users.index')
                ->with('error', 'Gagal terhubung ke layanan penyimpanan saat memperbarui user. Silakan coba lagi.')
                ->withInput($request->except('password'));
        }

        return redirect()->route('users.index')
            ->with('success', "Data user {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, string $nip): RedirectResponse
    {
        try {
            $user = $this->repository->toggleUserStatus($nip, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('users.index')
                ->with('error', collect($e->errors())->flatten()->first());
        } catch (Throwable $e) {
            report($e);
            return redirect()->route('users.index')
                ->with('error', 'Gagal terhubung ke layanan penyimpanan saat mengubah status user.');
        }

        return redirect()->route('users.index')
            ->with('success', "{$user->name} diperbarui: {$user->status}.");
    }

    public function destroy(Request $request, string $nip): RedirectResponse
    {
        try {
            $deleted = $this->repository->deleteUser($nip, $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('users.index')
                ->with('error', collect($e->errors())->flatten()->first());
        } catch (Throwable $e) {
            report($e);
            return redirect()->route('users.index')
                ->with('error', 'Gagal terhubung ke layanan penyimpanan saat menghapus user.');
        }

        return redirect()->route('users.index')
            ->with('success', "User {$deleted->nip} berhasil dihapus.");
    }

    public function exportExcel()
    {
        $rows = array_map(fn (User $u): array => [
            'NIP' => $u->nip,
            'Nama Lengkap' => $u->name,
            'Email Korporat' => $u->email,
            'Role Akses' => $u->role,
            'Cabang Penempatan' => $u->branch,
            'Status' => $u->status,
            'Login Terakhir' => $u->last_login ?: '-',
        ], $this->repository->listUsers());

        return ExcelExportService::download('data-user-erafone.xlsx', $rows);
    }
}

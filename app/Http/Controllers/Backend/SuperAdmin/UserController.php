<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function authorizeUserManagement(User $targetUser, ?string $requestedRole = null): void
    {
        $actor = Auth::user();
        abort_if($targetUser->dinas_id !== $actor->dinas_id, 403, 'Anda tidak memiliki akses ke user ini.');

        if (!$actor->hasRole('super_admin')) {
            abort_if($targetUser->hasRole('super_admin'), 403, 'Hanya Super Admin yang dapat mengelola akun Super Admin.');
            abort_if($requestedRole === 'super_admin', 403, 'Hanya Super Admin yang dapat menetapkan role Super Admin.');
        }
    }
    public function index(Request $request)
    {
        $query = User::where('dinas_id', Auth::user()->dinas_id)
            ->with(['roles', 'lembaga']);

        if ($request->filled('role') && $request->role != 'Semua Role') {
            $query->role($request->role);
        }

        if ($request->filled('status') && $request->status != 'Semua Status') {
            $query->where('is_active', $request->status == 'Aktif');
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('nip', 'like', '%' . $search . '%')
                    ->orWhereHas('lembaga', function ($ql) use ($search) {
                        $ql->where('nama_lembaga', 'like', '%' . $search . '%')
                            ->orWhere('npsn', 'like', '%' . $search . '%');
                    });
            });
        }

        $sort = $request->input('sort', 'default');
        match ($sort) {
            'az' => $query->orderBy('users.name', 'asc'),
            'za' => $query->orderBy('users.name', 'desc'),
            'terlama' => $query->orderBy('users.created_at', 'asc'),
            'terbaru' => $query->orderBy('users.created_at', 'desc'),
            default => $query->orderByRaw(
                "CASE WHEN EXISTS (
                    SELECT 1 FROM model_has_roles
                    INNER JOIN roles ON roles.id = model_has_roles.role_id
                    WHERE model_has_roles.model_id = users.id
                      AND model_has_roles.model_type = ?
                      AND roles.name = 'super_admin'
                ) THEN 0 ELSE 1 END",
                [User::class]
            )->orderBy('users.created_at', 'desc'),
        };

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $users = $query->paginate($perPage)->withQueryString();

        $roles = Role::whereIn('name', ['super_admin', 'verifikator', 'head_of_dept', 'admin_lembaga', 'bidang_dikmas', 'bidang_paud'])->get();

        // Filter lembaga yang belum memiliki user dengan role admin_lembaga
        $lembagas = \App\Models\Lembaga::where('dinas_id', Auth::user()->dinas_id)
            ->whereDoesntHave('users', function ($q) {
                $q->role('admin_lembaga');
            })
            ->orderBy('nama_lembaga')
            ->get();

        return view('backend.super_admin.users.index', compact('users', 'roles', 'lembagas', 'sort', 'perPage'));
    }

    public function store(Request $request)
    {
        $actor = Auth::user();
        if (!$actor->hasRole('super_admin') && $request->role === 'super_admin') {
            abort(403, 'Hanya Super Admin yang dapat membuat akun Super Admin.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'nip' => 'nullable|string|max:50',
            'role' => 'required|exists:roles,name',
            'lembaga_id' => [
                Rule::requiredIf($request->role === 'admin_lembaga'),
                'nullable',
                Rule::exists('lembagas', 'id')->where('dinas_id', $actor->dinas_id),
            ],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'nip' => $request->nip,
            'dinas_id' => $actor->dinas_id,
            'lembaga_id' => $request->role == 'admin_lembaga' ? $request->lembaga_id : null,
            'is_active' => true,
        ]);

        $user->assignRole($request->role);

        return back()->with('success', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeUserManagement($user, $request->role);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'nip' => 'nullable|string|max:50',
            'role' => 'required|exists:roles,name',
            'lembaga_id' => [
                Rule::requiredIf($request->role === 'admin_lembaga'),
                'nullable',
                Rule::exists('lembagas', 'id')->where('dinas_id', Auth::user()->dinas_id),
            ],
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'nip' => $request->nip,
            'lembaga_id' => $request->role == 'admin_lembaga' ? $request->lembaga_id : null,
            'is_active' => $request->has('is_active'),
        ]);

        $user->syncRoles($request->role);

        return back()->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        $this->authorizeUserManagement($user);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        $user->delete();
        return back()->with('success', 'User berhasil dihapus.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->authorizeUserManagement($user);

        $request->validate(['password' => 'required|string|min:8']);

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password berhasil direset.');
    }
}

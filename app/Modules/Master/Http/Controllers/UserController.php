<?php

namespace App\Modules\Master\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Models\User;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;


class UserController extends Controller
{
    // ======================
    // LIST USER
    // ======================
public function index()
    {
        $users = User::orderBy('name')->get();

        return view('master::users.index', compact('users'));
    }

    // ======================
    // CREATE FORM
    // ======================
    public function create()
    {
        return view('master::users.create');
    }

    // ======================
    // STORE USER
    // ======================
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6'
        ]);

        User::create([
    'name' => $request->name,
    'email' => $request->email,
    'role' => $request->role,
    'password' => Hash::make($request->password),
]);

        return redirect()->route('users.index')
            ->with('success', 'User berhasil dibuat');
    }

    // ======================
    // EDIT FORM
    // ======================
    public function edit($id)
{
    $user    = User::findOrFail($id);
    $modules = Module::all();

    return view('master::users.edit', compact('user', 'modules'));
}

    // ======================
    // UPDATE USER
    // ======================
    public function update(Request $request, $id)
{
    $user = User::findOrFail($id);

    $request->validate([
        'name'      => 'required',
        'email'     => 'required|email|unique:users,email,' . $user->id,
        'role'      => 'required|in:admin,customer,pic,pic_khusus,gudang',
        'modules'   => 'nullable|array',
        'modules.*' => 'exists:modules,id',
    ]);

    $modules = $request->modules ?? [];

    if (in_array($request->role, ['customer', 'pic']) && count($modules) > 1) {
        return back()->withErrors([
            'modules' => 'Role ' . ($request->role === 'pic' ? 'PIC' : 'Customer') . ' hanya boleh diberi 1 akses.',
        ])->withInput();
    }

    $data = [
        'name'  => $request->name,
        'email' => $request->email,
        'role'  => $request->role,
    ];

    if ($request->filled('password')) {
        $request->validate([
            'password' => 'min:6|confirmed'
        ]);
        $data['password'] = Hash::make($request->password);
    }

    $user->update($data);

    // Modul gudang tetap (paket otomatis), admin tidak butuh pivot, sisanya sesuai pilihan admin
    $gudangModuleKeys = [
        'gudang', 'suplier', 'produk', 'produk_supplier',
        'quotation', 'purchase_order', 'stok_masuk', 'transfer',
        'distribusi', 'distribusi_retur',
    ];

    if ($request->role === 'admin') {
        $user->modules()->sync([]);
    } elseif ($request->role === 'gudang') {
        $user->modules()->sync(Module::whereIn('key', $gudangModuleKeys)->pluck('id'));
    } else {
        $user->modules()->sync($modules);
    }
    $this->simpanBatasMenu($user, $request);

    return redirect()->route('users.index')
        ->with('success', 'User berhasil diupdate');
}
    // ======================
    // DELETE USER
    // ======================
    public function destroy($id)
    {
        User::findOrFail($id)->delete();

        return back()->with('success', 'User berhasil dihapus');
    }

    // ======================
    // RESET PASSWORD (ADMIN)
    // ======================
    public function resetForm($id)
    {
        // non-admin hanya boleh mengganti password miliknya sendiri
        abort_unless(Auth::user()->isAdmin() || (int) $id === (int) Auth::id(), 403);

        $user = User::findOrFail($id);
        return view('master::users.reset-password', compact('user'));
    }

    public function resetPassword(Request $request, $id)
    {
        abort_unless(Auth::user()->isAdmin() || (int) $id === (int) Auth::id(), 403);

        $request->validate([
            'password' => 'required|min:6|confirmed'
        ]);

        $user = User::findOrFail($id);

        $user->password = Hash::make($request->password);
        $user->save();

        // Non-admin hanya bisa ganti password sendiri, dan tidak boleh membuka daftar user
        return redirect()->route(Auth::user()->isAdmin() ? 'users.index' : 'home')
            ->with('success', 'Password berhasil direset');
    }

    public function accessForm($id)
{
    $user    = User::findOrFail($id);
    $modules = Module::all();

    return view('master::users.access', compact('user', 'modules'));
}

public function updateAccess(Request $request, $id)
{
    $user = User::findOrFail($id);

    $request->validate([
        'role'        => 'required|in:admin,customer,pic,pic_khusus',
        'is_approved' => 'nullable|boolean',
        'modules'     => 'nullable|array',
        'modules.*'   => 'exists:modules,id',
    ]);

    $modules = $request->modules ?? [];

    if (in_array($request->role, ['customer', 'pic']) && count($modules) > 1) {
        return back()->withErrors([
            'modules' => 'Role ' . ($request->role === 'pic' ? 'PIC' : 'Customer') . ' hanya boleh diberi 1 akses.',
        ])->withInput();
    }

    $user->update([
        'role'        => $request->role,
        'is_approved' => $request->boolean('is_approved'),
    ]);

    $user->modules()->sync($request->role === 'admin' ? [] : $modules);
    $this->simpanBatasMenu($user, $request);

    return redirect()->route('users.index')->with('success', 'Hak akses user berhasil diperbarui');
}

/**
 * Simpan pilihan submenu per modul. Modul yang dipilih "penuh" (semua submenu dicentang) atau tidak mengirim
 * pilihan = tanpa batas (semua submenu). Hanya modul yang masih dimiliki user yang disimpan.
 */
private function simpanBatasMenu(User $user, Request $request): void
{
    try {
        \Illuminate\Support\Facades\DB::table('user_menu_akses')->where('user_id', $user->id)->delete();
        if (in_array($user->role, ['admin', 'gudang'], true)) {
            return;
        }
        $punya = $user->modules()->pluck('modules.key')->all();
        $penuh = (array) $request->input('menu_penuh', []);
        $menu = (array) $request->input('menu', []);
        $baris = [];
        foreach ($punya as $key) {
            if (! empty($penuh[$key])) {
                continue;
            }
            foreach (array_unique((array) ($menu[$key] ?? [])) as $path) {
                $path = (string) $path;
                if ($path !== '' && $path[0] === '/' && strlen($path) <= 255) {
                    $baris[] = ['user_id' => $user->id, 'modul_key' => $key, 'menu_path' => $path, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        if ($baris) {
            \Illuminate\Support\Facades\DB::table('user_menu_akses')->insert($baris);
        }
    } catch (\Throwable $e) {
        // tabel belum dibuat: pilihan submenu diabaikan, akses modul tetap tersimpan
        \Illuminate\Support\Facades\Log::warning('Simpan pilihan submenu gagal: ' . $e->getMessage());
    }
}
}
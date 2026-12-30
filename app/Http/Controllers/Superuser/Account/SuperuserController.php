<?php

namespace App\Http\Controllers\Superuser\Account;

use App\DataTables\Account\SuperuserTable;
use App\Entities\Account\Superuser;
use App\Entities\Utility\Role;
use App\Helper\UploadMedia;
use App\Http\Controllers\Controller;
use App\Services\ModuleAccessService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Validator;

class SuperuserController extends Controller
{
    public function json(Request $request, SuperuserTable $datatable) {
        return $datatable->build();
    }

    public function index()
    {
        return redirect()->route('superuser.account.user.index', ['type' => 'superuser']);
    }

    public function create()
    {
        return view('superuser.account.superuser.create');
    }

    public function store(Request $request)
    {
        if ($request->ajax()) {
            $validator = Validator::make($request->all(), [
                'username' => 'required|string|unique:superusers,username',
                'email' => 'required|email|unique:superusers,email',
                'password' => 'required_with:current_password|min:8|max:16|confirmed',
                'name' => 'nullable|string',
                'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
            ]);
    
            if ($validator->fails()) {
                $response['notification'] = [
                    'alert' => 'block',
                    'type' => 'alert-danger',
                    'header' => 'Error',
                    'content' => $validator->errors()->all(),
                ];
    
                return $this->response(400, $response);
            }
    
            if ($validator->passes()) {
                $role = Role::where('name', 'Admin')->firstOrFail();
    
                $superuser = new Superuser;
    
                $superuser->username = $request->username;
                $superuser->email = $request->email;
                $superuser->password = Hash::make($request->password);
                $superuser->name = $request->name;
                $superuser->is_superuser = 1;
    
                if (!empty($request->file('image'))) {
                    $superuser->image = UploadMedia::image($request->file('image'), Superuser::$directory_image);
                }
    
                if ($superuser->save()) {
                    $superuser->assignRole($role->name);
    
                    $response['notification'] = [
                        'alert' => 'notify',
                        'type' => 'success',
                        'content' => 'Success',
                    ];
    
                    $response['redirect_to'] = route('superuser.account.superuser.show', $superuser->id);
    
                    return $this->response(200, $response);
                }
            }
        }
    }

    public function show($id)
    {
        $data['account'] = Superuser::where('is_superuser', 1)->findOrFail($id);

        if (($data['account']->id == 1 OR $data['account']->email == 'contact.willystwn@gmail.com') AND !Auth::guard('superuser')->user()->hasRole('Developer')) {
            abort(403);
        }

        return view('superuser.account.superuser.show', $data);
    }

    public function edit($id)
    {
        $account = Superuser::where('is_superuser', 1)->findOrFail($id);

        if (($account->id == 1 OR $account->email == 'contact.willystwn@gmail.com') AND !Auth::guard('superuser')->user()->hasRole('Developer')) {
            abort(403);
        }

        // modul_akses NULL = belum dibatasi -> tampilkan semua tercentang.
        $modules = config('modules.items', []);
        $currentModules = ($account->modul_akses === null || $account->modul_akses === '')
            ? array_keys($modules)
            : ModuleAccessService::normalize($account->modul_akses);

        $actor = Auth::guard('superuser')->user();

        $data = [
            'result' => $account,
            'isSuperuser' => true,
            'modules' => $modules,
            'currentModules' => $currentModules,
            'divisions' => [],
            'profiles' => [],
            'addons' => [],
            'currentProfile' => null,
            'currentAddons' => [],
            'executiveRoles' => Superuser::EXECUTIVE_ROLES,
            'returnTab' => null,
            'linkedCustomers' => 0,
            'updateUrl' => route('superuser.account.superuser.update', $account->id),
            'backUrl' => route('superuser.account.user.index', ['type' => 'superuser']),
            'canEditIdentity' => $actor && $actor->hasRole('SuperAdmin'),
            'canEditModules' => $actor && $actor->hasAnyRole(['Developer', 'SuperAdmin']),
            'canManageRoles' => $actor && $actor->hasRole('SuperAdmin'),
            'passwordConfirmName' => 'password_confirmation',
            'formMethod' => 'PUT',
            'formHasFile' => true,
        ];

        return view('superuser.account.user.edit', $data);
    }

    public function update(Request $request, $id)
    {
        if ($request->ajax()) {
            $superuser = Superuser::where('is_superuser', 1)->find($id);

            if ($superuser === null) {
                abort(404);
            }

            $actor = Auth::guard('superuser')->user();
            $isSuperAdmin = $actor && $actor->hasRole('SuperAdmin');
            $canManageAccess = $actor && $actor->hasAnyRole(['Developer', 'SuperAdmin']);

            $rules = [
                'password' => 'nullable|min:8|max:16|confirmed',
                'name' => 'nullable|string',
                'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            ];

            if ($isSuperAdmin) {
                $rules['username'] = 'required|string';
                if ((string) $request->input('username') !== (string) $superuser->username) {
                    $rules['username'] .= '|unique:superusers,username,' . $id;
                }

                $rules['email'] = 'required|email';
                if ((string) $request->input('email') !== (string) $superuser->email) {
                    $rules['email'] .= '|unique:superusers,email,' . $id;
                }
            }

            $validator = Validator::make($request->all(), $rules);
    
            if ($validator->fails()) {
                return response()->json([
                    'IsError' => true,
                    'Message' => implode(' ', $validator->errors()->all()),
                ]);
            }
    
            if ($validator->passes()) {
                if ($isSuperAdmin) {
                    $superuser->username = $request->username;
                    $superuser->email = $request->email;
    
                    if (!empty($request->password)) {
                        $superuser->password = Hash::make($request->password);
                    }
                }
    
                $superuser->name = $request->name;
    
                if (!empty($request->file('image'))) {
                    if (is_file_exists(Superuser::$directory_image.$superuser->image)) {
                        remove_file(Superuser::$directory_image.$superuser->image);
                    }
    
                    $superuser->image = UploadMedia::image($request->file('image'), Superuser::$directory_image);
                }

                // Hanya Developer/SuperAdmin yang boleh membatasi modul superuser.
                if ($canManageAccess && $request->filled('modules_present')) {
                    $modules = array_values(array_intersect(
                        (array) $request->input('modules', []),
                        ModuleAccessService::codes()
                    ));

                    $superuser->modul_akses = json_encode($modules);
                    $superuser->can_access_mis = in_array('MIS', $modules, true) ? 1 : 0;
                }

                if ($canManageAccess && $request->has('executive_role')) {
                    $executive = $this->submittedExecutiveAccess($request->all());
                    $superuser->is_executive = $executive['is_executive'];
                    $superuser->executive_role = $executive['executive_role'];
                }
    
                if ($superuser->save()) {
                    return response()->json([
                        'IsError' => false,
                        'Message' => 'Superuser berhasil diubah',
                    ]);
                }

                return response()->json([
                    'IsError' => true,
                    'Message' => 'Gagal menyimpan perubahan',
                ]);
            }
        }
    }

    public function destroy(Request $request, $id)
    {
        if ($request->ajax()) {
            $superuser = Superuser::where('is_superuser', 1)->find($id);

            if ($superuser === null) {
                abort(404);
            }

            if ($superuser->hasRole('Developer') OR !Auth::guard('superuser')->user()->hasRole('SuperAdmin')) {
                abort(403);
            }

            $superuser->is_active = false;

            if ($superuser->save()) {
                $response['redirect_to'] = '#datatable';

                return $this->response(200, $response);
            }
        }
    }

    public function restore(Request $request, $id)
    {
        if ($request->ajax()) {
            $superuser = Superuser::where('is_superuser', 1)->find($id);

            if ($superuser === null) {
                abort(404);
            }

            if ($superuser->hasRole('Developer') OR !Auth::guard('superuser')->user()->hasRole('SuperAdmin')) {
                abort(403);
            }

            $superuser->is_active = true;

            if ($superuser->save()) {
                $response['redirect_to'] = '#datatable';

                return $this->response(200, $response);
            }
        }
    }

    public function assignRole(Request $request, $id)
    {
        if ($request->ajax()) {
            $role = Role::find($request->role);
            $superuser = Superuser::where('is_superuser', 1)->find($id);

            if ($role === null OR $superuser === null) {
                abort(404);
            }

            $superuser->assignRole($role->name);

            $response['notification'] = [
                'alert' => 'notify',
                'type' => 'success',
                'content' => 'Success',
            ];

            $response['redirect_to'] = 'reload()';
            return $this->response(200, $response);
        }
    }

    public function removeRole(Request $request, $id)
    {
        if ($request->ajax()) {
            $role = Role::find($request->role);
            $superuser = Superuser::where('is_superuser', 1)->find($id);

            if ($role === null OR $superuser === null) {
                abort(404);
            }

            if ($role->name == 'Developer' AND Auth::guard('superuser')->id() != 1) {
                abort(403);
            }

            $superuser->removeRole($role->name);

            $response['notification'] = [
                'alert' => 'notify',
                'type' => 'success',
                'content' => 'Success',
            ];

            $response['redirect_to'] = 'reload()';
            return $this->response(200, $response);
        }
    }

    protected function submittedExecutiveAccess($post)
    {
        $role = trim((string) ($post['executive_role'] ?? ''));

        if ($role !== '' && array_key_exists($role, Superuser::EXECUTIVE_ROLES)) {
            return [
                'is_executive'   => 1,
                'executive_role' => $role,
            ];
        }

        return [
            'is_executive'   => 0,
            'executive_role' => null,
        ];
    }

    public function syncPermission(Request $request, $id)
    {
        if ($request->ajax()) {
            $superuser = Superuser::where('is_superuser', 1)->findOrFail($id);

            $superuser->syncPermissions($request->permissions);

            $response['notification'] = [
                'alert' => 'notify',
                'type' => 'success',
                'content' => 'Success',
            ];

            $response['redirect_to'] = 'reload()';
            
            return $this->response(200, $response);
        }
    }
}

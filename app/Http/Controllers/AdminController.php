<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Audit;
use App\Models\Bast;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class AdminController extends Controller {
    public function index(Request $r) {
        abort_unless($r->user()->admin(), 403);

        return view('admin.index', ['audits' => Audit::latest()->limit(30)->get()]);
    }

    private function tableOptions(Request $r, array $fields): array {
        $sort = $r->query('sort', 'name');
        $sort = is_string($sort) && array_key_exists($sort, $fields) ? $sort : 'name';
        $dir = $r->query('dir') === 'desc' ? 'desc' : 'asc';
        $size = $r->query('per_page', '10');
        $perPage = is_scalar($size) && in_array((string) $size, ['10', '25', '50', '100'], true) ? (int) $size : 10;
        $search = $r->query('q', '');
        $q = is_string($search) ? mb_substr(trim($search), 0, 150) : '';

        return compact('sort', 'dir', 'perPage', 'q');
    }

    public function users(Request $r) {
        abort_unless($r->user()->admin(), 403);
        $fields = [
            'name' => 'Nama',
            'email' => 'Email',
            'nip' => 'NIP',
            'position' => 'Jabatan',
            'opd' => 'Unit Kerja utama & tambahan',
            'role' => 'Role',
            'functions' => 'Fungsi',
            'active' => 'Status'
        ];
        $opts = $this->tableOptions($r, $fields);
        $query = User::query()
            ->select('users.*')
            ->leftJoin('opds', 'opds.id', '=', 'users.opd_id')
            ->with(['opd', 'additionalAssignments.opd']);
        if ($opts['q'] !== '') {
            $value = '%' . $opts['q'] . '%';
            $query->where(function ($query) use ($value) {
                foreach (['users.name', 'users.email', 'users.nip', 'users.position', 'opds.name'] as $field) {
                    $query->orWhere($field, 'like', $value);
                }
                $query->orWhereHas(
                    'additionalAssignments',
                    fn($a) => $a
                        ->where('position', 'like', $value)
                        ->orWhereHas('opd', fn($o) => $o->where('name', 'like', $value))
                );
            });
        }
        $column = $opts['sort'] === 'opd' ? 'opds.name' : 'users.' . $opts['sort'];
        $query->orderBy($column, $opts['dir'])->orderBy('users.id');
        if ($r->routeIs('admin.users.export')) {
            return $this->csvDownload('pengguna.csv', [
                'id', 'nama', 'email', 'nip', 'jabatan', 'fungsi', 'role', 'aktif',
                'opd_id', 'unit_kerja_utama', 'opd_id_tambahan', 'unit_kerja_tambahan', 'penugasan_tambahan'
            ], $query->lazy(200)->map(function (User $person) {
                $assignments = $person->additionalAssignments->sortBy('opd_id')->values()->map(fn($assignment) => [
                    'opd_id' => $assignment->opd_id,
                    'unit_kerja' => $assignment->opd?->name,
                    'jabatan' => $assignment->position,
                    'fungsi' => $assignment->functions ?? [],
                ]);
                return [
                    $person->id, $person->name, $person->email, $person->nip, $person->position,
                    implode(', ', $person->functions ?? []), $person->role, (int) $person->active,
                    $person->opd_id, $person->opd?->name,
                    $assignments->pluck('opd_id')->implode(', '),
                    $assignments->pluck('unit_kerja')->implode(' | '),
                    $assignments->toJson(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            }));
        }
        $records = $query->paginate($opts['perPage'])
            ->appends([
                'sort' => $opts['sort'],
                'dir' => $opts['dir'],
                'per_page' => $opts['perPage'],
                'q' => $opts['q']
            ]);

        return view('admin.users', [...$opts, 'fields' => $fields, 'records' => $records]);
    }

    public function opds(Request $r) {
        abort_unless($r->user()->admin(), 403);
        $fields = [
            'id' => 'ID Unit Kerja',
            'name' => 'Nama Unit Kerja',
            'address' => 'Alamat',
            'phone' => 'Telepon / faks',
            'coordinates' => 'Koordinat',
            'users_count' => 'Pengguna',
            'assets_count' => 'Aset'
        ];
        $opts = $this->tableOptions($r, $fields);
        $query = Opd::query()->withCount(['users', 'additionalUsers', 'assets']);
        if ($opts['q'] !== '') {
            $value = '%' . $opts['q'] . '%';
            $query->where(
                fn($query) => $query
                    ->where('name', 'like', $value)
                    ->orWhere('address', 'like', $value)
                    ->orWhere('phone', 'like', $value)
            );
        }
        if ($opts['sort'] === 'coordinates') {
            $opts['sort'] = 'name';
        }
        if ($opts['sort'] === 'users_count') {
            $query->orderByRaw('users_count + additional_users_count ' . $opts['dir']);
        } else {
            $query->orderBy($opts['sort'], $opts['dir']);
        }
        $query->orderBy('id');
        if ($r->routeIs('admin.opds.export')) {
            return $this->csvDownload('unit-kerja.csv', [
                'opd_id', 'nama_opd', 'alamat', 'telepon', 'latitude', 'longitude', 'jumlah_pengguna', 'jumlah_aset'
            ], $query->lazy(200)->map(fn(Opd $opd) => [
                $opd->id, $opd->name, $opd->address, $opd->phone,
                $opd->latitude === null ? null : (float) $opd->latitude,
                $opd->longitude === null ? null : (float) $opd->longitude,
                $opd->users_count + $opd->additional_users_count, $opd->assets_count,
            ]));
        }
        $records = $query->paginate($opts['perPage'])
            ->appends([
                'sort' => $opts['sort'],
                'dir' => $opts['dir'],
                'per_page' => $opts['perPage'],
                'q' => $opts['q']
            ]);

        return view('admin.opds', [...$opts, 'fields' => $fields, 'records' => $records]);
    }

    private function csvDownload(string $filename, array $headers, iterable $rows) {
        return response()->streamDownload(function () use ($headers, $rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers, ';', '"', '');
            foreach ($rows as $row) {
                $safe = array_map(static function ($value) {
                    if (is_int($value) || is_float($value)) {
                        return $value;
                    }
                    $text = (string) $value;
                    // Neutralize spreadsheet formula injection, including leading whitespace.
                    return preg_match('/^(?:[\x00-\x20]*[=+\-@]|[\t\r\n])/u', $text) ? "'" . $text : $text;
                }, $row);
                fputcsv($file, $safe, ';', '"', '');
            }
            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff'
        ]);
    }

    public function createUser(Request $r) {
        abort_unless($r->user()->admin(), 403);

        return view('admin.user-page', ['person' => new User(), 'opds' => Opd::orderBy('name')->get()]);
    }

    public function editUser(Request $r, User $person) {
        abort_unless($r->user()->admin(), 403);

        return view('admin.user-page', ['person' => $person, 'opds' => Opd::orderBy('name')->get()]);
    }

    public function createOpd(Request $r) {
        abort_unless($r->user()->admin(), 403);

        return view('admin.opd-page', ['opd' => new Opd()]);
    }

    public function editOpd(Request $r, Opd $opd) {
        abort_unless($r->user()->admin(), 403);

        return view('admin.opd-page', ['opd' => $opd]);
    }

    public function resolveOpdCoordinates(Request $r) {
        abort_unless($r->user()->admin(), 403);
        $data = $r->validate(['url' => 'required|url|max:2048']);
        $url = trim($data['url']);
        if (!$this->isAllowedGoogleMapsUrl($url, true)) {
            return response()->json(['message' => 'Gunakan tautan berbagi maps.app.goo.gl atau goo.gl.'], 422);
        }

        $expandedUrl = $url;
        try {
            for ($redirect = 0; $redirect <= 5; $redirect++) {
                $response = Http::timeout(8)->withOptions(['allow_redirects' => false])->get($expandedUrl);
                if ($response->status() < 300 || $response->status() >= 400) {
                    break;
                }
                $location = $response->header('Location');
                if (!$location || $redirect === 5) {
                    return response()->json(['message' => 'Tautan berbagi memiliki pengalihan yang tidak valid.'], 422);
                }
                $expandedUrl = (string) \GuzzleHttp\Psr7\UriResolver::resolve(
                    new \GuzzleHttp\Psr7\Uri($expandedUrl),
                    new \GuzzleHttp\Psr7\Uri($location)
                );
                if (!$this->isAllowedGoogleMapsUrl($expandedUrl)) {
                    return response()->json(['message' => 'Tautan berbagi mengarah ke domain yang tidak diizinkan.'], 422);
                }
            }
        } catch (\Throwable $exception) {
            return response()->json(['message' => 'Tautan Google Maps tidak dapat dibuka. Pastikan link masih aktif dan coba lagi.'], 422);
        }

        if (!$response->successful() || !$this->isAllowedGoogleMapsUrl($expandedUrl)) {
            return response()->json(['message' => 'Tautan tidak mengarah ke halaman Google Maps yang didukung.'], 422);
        }

        $coordinates = $this->googleMapsCoordinates($expandedUrl);
        if (!$coordinates) {
            return response()->json(['message' => 'Koordinat tidak ditemukan pada tautan Google Maps tersebut.'], 422);
        }

        return response()->json(['latitude' => $coordinates[0], 'longitude' => $coordinates[1]]);
    }

    private function googleMapsCoordinates(string $url): ?array {
        $decoded = rawurldecode($url);
        $match = null;
        if (!preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $decoded, $match)) {
            if (!preg_match('/(?:[?&](?:query|q|ll|center|destination)=)(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $decoded, $match)) {
                preg_match('/\/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $decoded, $match);
            }
        }
        if (!$match) {
            return null;
        }
        $latitude = (float) $match[1];
        $longitude = (float) $match[2];

        return abs($latitude) <= 90 && abs($longitude) <= 180 ? [$latitude, $longitude] : null;
    }

    private function isAllowedGoogleMapsUrl(string $url, bool $shortOnly = false): bool {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        $shortHosts = ['maps.app.goo.gl', 'goo.gl'];
        if ($shortOnly) {
            return in_array($host, $shortHosts, true);
        }

        return in_array($host, [...$shortHosts, 'google.com', 'www.google.com', 'maps.google.com'], true);
    }

    public function user(Request $r) {
        abort_unless($r->user()->admin(), 403);
        $d = $r->validate([
            'id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:150',
            'email' => ['required', 'email', Rule::unique('users')->ignore($r->input('id'))],
            'password' => [$r->filled('id') ? 'nullable' : 'required', ...\App\Services\PasswordPolicy::rules()],
            'role' => 'required|in:admin,user',
            'functions' => 'nullable|array',
            'functions.*' => 'in:manager,holder,responsible',
            'opd_id' => 'required|exists:opds,id',
            'nip' => 'nullable|string|max:30',
            'position' => 'nullable|string|max:150',
            'active' => 'required|boolean',
            'assignments_present' => 'nullable|in:1',
            'assignments' => 'nullable|array|max:20',
            'assignments.*' => 'array',
            'assignments.*.opd_id' => 'nullable|integer|exists:opds,id',
            'assignments.*.position' => 'nullable|string|max:150',
            'assignments.*.functions' => 'nullable|array|max:3',
            'assignments.*.functions.*' => 'in:manager,holder,responsible'
        ]);
        if ((int) ($d['id'] ?? 0) === $r->user()->id) {
            abort_unless(
                $d['role'] === 'admin' && $d['active'],
                422,
                'Akun admin aktif sendiri tidak boleh diturunkan.'
            );
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($d, $r) {
            $u = isset($d['id']) ? User::lockForUpdate()->findOrFail($d['id']) : new User();
            $additional = [];
            $primary = (int) $d['opd_id'];
            $functions = array_values(array_unique($d['functions'] ?? []));
            $rows =
                isset($d['assignments_present']) || isset($d['assignments'])
                    ? $d['assignments'] ?? []
                    : ($u->exists
                        ? $u
                            ->additionalAssignments()
                            ->get()
                            ->map->only(['opd_id', 'position', 'functions'])
                            ->all()
                        : []);
            foreach ($rows as $row) {
                if (empty($row['opd_id']) && empty($row['position']) && empty($row['functions'])) {
                    continue;
                }
                $id = (int) ($row['opd_id'] ?? 0);
                if (
                    !$id ||
                    $id === $primary ||
                    isset($additional[$id]) ||
                    !filled($row['position'] ?? null) ||
                    empty($row['functions'])
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'assignments' => 'Setiap penugasan perlu Unit Kerja berbeda, jabatan dan minimal satu fungsi.'
                    ]);
                }
                $additional[$id] = [
                    'opd_id' => $id,
                    'position' => $row['position'],
                    'functions' => array_values(array_unique($row['functions']))
                ];
            }
            $scope = [$primary => $functions];
            foreach ($additional as $id => $row) {
                $scope[$id] = $row['functions'];
            }
            if ($u->exists) {
                foreach (Asset::where('holder_id', $u->id)->get() as $asset) {
                    abort_unless(
                        $d['active'] && in_array('holder', $scope[$asset->holderOpdId()] ?? [], true),
                        422,
                        'Selesaikan pengembalian aset sebelum mencabut penugasan.'
                    );
                }
                $pending = Bast::where('status', 'pending')
                    ->where(
                        fn($q) => $q
                            ->where('manager_id', $u->id)
                            ->orWhere('user_id', $u->id)
                            ->orWhere('responsible_id', $u->id)
                    )
                    ->with('asset')
                    ->get();
                foreach ($pending as $bast) {
                    $required = [];
                    if ((int) $bast->user_id === (int) $u->id) {
                        $required[] = ['holder', $bast->holderOpdId()];
                    }
                    if ((int) $bast->responsible_id === (int) $u->id) {
                        $required[] = ['responsible', $bast->asset->opd_id];
                    }
                    foreach ($required as [$function, $opdId]) {
                        abort_unless(
                            $d['active'] && in_array($function, $scope[$opdId] ?? [], true),
                            422,
                            'Selesaikan atau batalkan BAST pending sebelum mencabut penugasan.'
                        );
                    }
                }
            }
            unset($d['id'], $d['assignments'], $d['assignments_present']);
            if (empty($d['password'])) {
                unset($d['password']);
            }
            $d['functions'] = $functions;
            if (isset($d['password'])) {
                $d['password'] = \Illuminate\Support\Facades\Hash::make($d['password']);
            }
            $u->fill($d);
            $revoke = !$u->exists || $u->isDirty(['password', 'email', 'active']);
            if ($revoke && $u->exists) {
                $original = User::findOrFail($u->id);
                \App\Services\PasswordResetService::revoke($original);
                $u->remember_token = \Illuminate\Support\Str::random(60);
            }
            $u->save();
            if ($revoke) {
                \App\Services\PasswordResetService::revoke($u);
                \App\Services\PasswordResetService::invalidateSessions($u);
            }
            $u->additionalAssignments()->delete();
            $u->additionalAssignments()->createMany(array_values($additional));
            Audit::create([
                'actor_id' => $r->user()->id,
                'action' => 'user.saved',
                'data' => ['user' => $u->id, 'assignments' => array_values($additional)]
            ]);
        });

        return redirect()->route('admin.users.index')->with('success', 'Akun disimpan.');
    }

    public function opd(Request $r) {
        abort_unless($r->user()->admin(), 403);
        $d = $r->validate([
            'id' => 'nullable|exists:opds,id',
            'name' => 'required|string|max:150',
            'address' => 'required|string|max:400',
            'phone' => 'nullable|string|max:100'
        ]);
        $d['name'] = trim($d['name']);
        if (
            Opd::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($d['name'])])
                ->when(isset($d['id']), fn($q) => $q->where('id', '!=', $d['id']))
                ->exists()
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'Nama Unit Kerja sudah terdaftar.']);
        }
        $o = isset($d['id']) ? Opd::findOrFail($d['id']) : new Opd();
        unset($d['id']);
        $submitted = $r->only(['latitude', 'longitude']);
        if ($submitted !== []) {
            $d = array_replace($d, \App\Services\AssetCoordinates::forOpd(array_replace(
                ['latitude' => $o->latitude, 'longitude' => $o->longitude],
                $submitted
            )));
        }
        $o->fill($d);
        $o->save();
        Audit::create(['actor_id' => $r->user()->id, 'action' => 'opd.saved', 'data' => ['opd' => $o->id]]);

        return redirect()->route('admin.opds.index')->with('success', 'Unit Kerja disimpan.');
    }

    public function profile() {
        return view('auth.profile');
    }

    public function updateProfile(Request $r) {
        $data = $r->validate([
            'name' => ['required', 'string', 'max:150'],
            'current_password' => ['required', 'string', 'current_password'],
        ]);
        \Illuminate\Support\Facades\DB::transaction(function () use ($r, $data) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->active, 403);
            if (!\Illuminate\Support\Facades\Hash::check($data['current_password'], $user->password)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini tidak sesuai.',
                ]);
            }
            // Explicit allow-list: no role, assignment, recovery email or official NIP changes.
            $previous = $user->name;
            $user->name = trim($data['name']);
            if ($user->isDirty('name')) {
                $user->save();
                Audit::create([
                    'actor_id' => $user->id,
                    'action' => 'profile.updated',
                    'data' => ['user' => $user->id, 'field' => 'name', 'before' => $previous, 'after' => $user->name],
                ]);
            }
        });
        return redirect()->route('profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $r) {
        $d = $r->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', ...\App\Services\PasswordPolicy::rules()]
        ]);
        $user = \Illuminate\Support\Facades\DB::transaction(function () use ($d, $r) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            if (!\Illuminate\Support\Facades\Hash::check($d['current_password'], $user->password)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
            }
            $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($d['password']), 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
            \App\Services\PasswordResetService::revoke($user);
            \App\Services\PasswordResetService::invalidateSessions($user);
            return $user;
        });
        $r->session()->regenerate(true);
        $r->session()->put('asetra.auth_fingerprint', \App\Services\PasswordResetService::fingerprint($user));
        \Illuminate\Support\Facades\Auth::setUser($user);

        return back()->with('success', 'Kata sandi diperbarui.');
    }
}

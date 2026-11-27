<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Models\Table;
use App\Models\TableSession;
use App\Services\TableSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TableController extends Controller
{
    public function index(Request $request): View
    {
        return $this->tableList($request);
    }

    private function tableList(Request $request, ?TableSession $qrSession = null): View
    {
        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 80) : '';
        $status = $request->query('status');
        $status = in_array($status, ['available', 'open'], true) ? $status : '';

        $tables = Table::query()->with('activeSession');

        if ($search !== '') {
            $pattern = strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']);
            $tables->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%'.$pattern.'%']);
        }

        match ($status) {
            'available' => $tables->whereDoesntHave('activeSession'),
            'open' => $tables->whereHas('activeSession'),
            default => null,
        };

        $filters = array_filter(['q' => $search, 'status' => $status], fn ($value) => $value !== '');
        $tables = $tables->orderBy('name')->paginate(24)->appends($filters);

        return view('back-office.tables.index', [
            'tables' => $tables->withPath(route('back-office.tables.index')),
            'listQuery' => $tables->currentPage() > 1 ? $filters + ['page' => $tables->currentPage()] : $filters,
            'search' => $search,
            'status' => $status,
            'canAddTables' => Gate::any(['access-shop', 'access-admin']),
            'qrSession' => $qrSession,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Gate::any(['access-shop', 'access-admin']), 403);

        $validated = $request->validate(
            ['name' => ['required', 'string', 'max:80', 'unique:tables,name']],
            [
                'name.required' => 'กรุณาระบุชื่อโต๊ะ',
                'name.string' => 'กรุณาระบุชื่อโต๊ะเป็นข้อความ',
                'name.max' => 'ชื่อโต๊ะต้องไม่เกิน 80 ตัวอักษร',
                'name.unique' => 'มีโต๊ะชื่อนี้แล้ว',
            ],
        );

        try {
            Table::create($validated);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'มีโต๊ะชื่อนี้แล้ว']);
        }

        return to_route('back-office.tables.index')->with('status', 'เพิ่มโต๊ะแล้ว');
    }

    public function history(Table $table): View
    {
        return view('back-office.tables.history', [
            'table' => $table,
            'sessions' => $table->sessions()->withExists('unpaidClosure')->latest('opened_at')->latest('id')->paginate(25),
        ]);
    }

    public function open(Request $request, Table $table, TableSessionService $sessions): RedirectResponse
    {
        $session = $sessions->open($table);

        return to_route('back-office.tables.sessions.qr', [
            'tableSession' => $session,
            ...$request->only(['q', 'status', 'page']),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function qr(Request $request, TableSession $tableSession): Response
    {
        abort_if($tableSession->isPickup(), 404);

        $headers = ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer'];

        if ($tableSession->closed_at === null) {
            return response($this->tableList($request, $tableSession), 200, $headers);
        }

        return response()->view('back-office.tables.qr', [
            'tableSession' => $tableSession,
        ], 410, $headers);
    }
}

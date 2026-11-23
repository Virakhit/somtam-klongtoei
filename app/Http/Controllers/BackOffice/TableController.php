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

        return view('back-office.tables.index', [
            'tables' => $tables->orderBy('name')->paginate(24)
                ->appends(array_filter(['q' => $search, 'status' => $status], fn ($value) => $value !== '')),
            'search' => $search,
            'status' => $status,
            'canAddTables' => Gate::any(['access-shop', 'access-admin']),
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
            'sessions' => $table->sessions()->latest('opened_at')->latest('id')->paginate(25),
        ]);
    }

    public function open(Table $table, TableSessionService $sessions): RedirectResponse
    {
        $session = $sessions->open($table);

        return to_route('back-office.tables.sessions.qr', $session)->header('Cache-Control', 'no-store, private');
    }

    public function qr(TableSession $tableSession): Response
    {
        $open = $tableSession->closed_at === null;

        return response()->view('back-office.tables.qr', [
            'tableSession' => $tableSession,
            'orderUrl' => $open ? route('ordering.tables.resolve', ['token' => $tableSession->qr_token]) : null,
        ], $open ? 200 : 410, ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }
}

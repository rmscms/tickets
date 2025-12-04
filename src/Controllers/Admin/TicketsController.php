<?php

namespace RMS\Tickets\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Query\Builder;
use RMS\Core\Controllers\Admin\AdminController;
use RMS\Core\Contracts\Filter\ShouldFilter;
use RMS\Core\Contracts\Form\HasForm;
use RMS\Core\Contracts\List\HasList;
use RMS\Core\Contracts\Stats\HasStats;
use RMS\Core\Data\Field;
use RMS\Core\Data\StatCard;
use RMS\Core\View\HelperList\Generator as ListGenerator;

/**
 * 🎫 کنترلر مدیریت تیکت‌ها در بخش ادمین
 * 
 * این کنترلر از مدل‌های قابل تنظیم استفاده می‌کند.
 * برای سفارشی‌سازی، در config/tickets.php تنظیم کنید.
 */
class TicketsController extends AdminController implements HasList, HasForm, ShouldFilter, HasStats
{
    public function table(): string
    {
        return 'tickets';
    }

    public function modelName(): string
    {
        return $this->getTicketModel();
    }

    public function baseRoute(): string
    {
        return 'tickets';
    }

    public function routeParameter(): string
    {
        return 'ticket';
    }

    public function query(Builder $sql): void
    {
        $sql->leftJoin('users', 'users.id', '=', 'a.user_id')
            ->leftJoin('departments', 'departments.id', '=', 'a.department_id')
            ->leftJoin('ticket_status', 'ticket_status.id', '=', 'a.status_id')
            ->addSelect(
                'ticket_status.color as status_color',
                'ticket_status.name as status_name',
                'departments.name as department_name'
            )
            ->orderByDesc('a.id');
    }

    public function getListFields(): array
    {
        $statusModel = $this->getTicketStatusModel();
        $departmentModel = $this->getDepartmentModel();
        $adminModel = $this->getAdminModel();

        $statuses = $statusModel::active()->pluck('name', 'id')->toArray();
        $departments = $departmentModel::active()->pluck('name', 'id')->toArray();
        $admins = $adminModel::all()->pluck('name', 'id')->toArray();

        return [
            Field::make('id')->withTitle('شناسه')->width('80px')->sortable(),
            Field::make('title')->withTitle('عنوان')->searchable()->sortable(),
            Field::make('user_name', 'users.name')->withTitle('کاربر')->searchable(),

            Field::select('department_id')
                ->withTitle('دپارتمان')
                ->setOptions(['' => 'همه'] + $departments)
                ->customMethod('displayDepartment')
                ->width('140px'),

            Field::make('status_id', 'a.status_id')
                ->withTitle('وضعیت')
                ->setOptions(['' => 'همه'] + $statuses)
                ->customMethod('renderStatus')
                ->width('140px'),

            Field::select('admin_id')
                ->withTitle('ادمین مسئول')
                ->setOptions(['' => 'همه', '0' => 'بدون ادمین'] + $admins)
                ->customMethod('displayAdmin')
                ->width('140px'),

            Field::select('open')
                ->withTitle('باز/بسته')
                ->setOptions(['' => 'همه', '1' => 'باز', '0' => 'بسته'])
                ->customMethod('displayOpenStatus')
                ->width('100px'),

            Field::make('created_at', 'a.created_at')
                ->withTitle('تاریخ ایجاد')
                ->sortable()
                ->filterType(Field::DATE)
                ->width('140px'),
        ];
    }

    protected function beforeGenerateList(ListGenerator &$generator): void
    {
        parent::beforeGenerateList($generator);
        $generator->removeActions('destroy');
        $generator->removeActions('edit');
        $generator->create = false;
    }

    public function getFieldsForm(): array
    {
        return [
            Field::string('title', 'عنوان تیکت')->required(),
        ];
    }

    public function getStats(?Builder $query = null): array
    {
        try {
            $ticketModel = $this->getTicketModel();
            
            $openCount = $ticketModel::where('open', true)->count();
            $closedCount = $ticketModel::where('open', false)->count();
            $totalCount = $ticketModel::count();
            $todayCount = $ticketModel::whereDate('created_at', today())->count();

            return [
                StatCard::make('همه', (string)$totalCount)->withIcon('list')->withColor('primary'),
                StatCard::make('باز', (string)$openCount)->withIcon('folder-open')->withColor('info'),
                StatCard::make('بسته', (string)$closedCount)->withIcon('folder')->withColor('secondary'),
                StatCard::make('امروز', (string)$todayCount)->withIcon('calendar')->withColor('success'),
            ];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function renderStatus($row)
    {
        $color = $row->status_color ?? 'badge badge-secondary';
        $name = $row->status_name ?? 'نامشخص';
        return '<span class="' . $color . '">' . $name . '</span>';
    }

    public function displayDepartment($row)
    {
        return $row->department_name;
    }

    public function displayAdmin($row)
    {
        if ($row->admin_id) {
            $adminModel = $this->getAdminModel();
            $admin = $adminModel::find($row->admin_id);
            return $admin ? $admin->name : 'نامشخص';
        }
        return '<span class="text-muted">بدون ادمین</span>';
    }

    public function displayOpenStatus($row)
    {
        return $row->open
            ? '<span class="badge bg-success">باز</span>'
            : '<span class="badge bg-secondary">بسته</span>';
    }

    public function rules(): array
    {
        return [
            'department_id' => 'required|exists:departments,id',
            'message' => 'required|string|min:10',
        ];
    }

    /**
     * 🔧 Helper methods برای دریافت مدل‌های قابل تنظیم
     */
    protected function getTicketModel(): string
    {
        return config('tickets.models.ticket', \RMS\Tickets\Models\Ticket::class);
    }

    protected function getTicketStatusModel(): string
    {
        return config('tickets.models.ticket_status', \RMS\Tickets\Models\TicketStatus::class);
    }

    protected function getDepartmentModel(): string
    {
        return config('tickets.models.department', \App\Models\Department::class);
    }

    protected function getAdminModel(): string
    {
        return config('tickets.models.admin', \App\Models\Admin::class);
    }

    /**
     * 📊 دریافت آمار کاربر - قابل override در پروژه
     */
    protected function getUserStats($user): array
    {
        $thirtyDaysAgo = now()->subDays(30);
        
        return [
            'credit' => (int)($user->credit ?? 0),
            'debt' => (int)($user->debt ?? 0),
            'accounts_30d' => 0,
            'payments_30d' => 0,
        ];
    }

    /**
     * نمایش جزئیات تیکت (چت)
     */
    public function show(Request $request, string|int $id)
    {
        $ticketModel = $this->getTicketModel();
        $statusModel = $this->getTicketStatusModel();
        $adminModel = $this->getAdminModel();

        $ticket = $ticketModel::with(['user', 'admin', 'department', 'status', 'details.admin', 'details.user'])
            ->findOrFail($id);

        $statuses = $statusModel::active()->get();
        $admins = $adminModel::all();

        $userStats = $this->getUserStats($ticket->user);

        $this->view->setTpl('tickets::admin.show')
            ->withCss('tickets.css')
            ->withPlugins(['confirm-modal'])
            ->withJs('tickets.js')
            ->withVariables(compact('ticket', 'statuses', 'admins', 'userStats'))
            ->withJsVariables([
                'ticketId' => $ticket->id,
                'apiEndpoints' => [
                    'reply' => route('admin.tickets.reply', $ticket->id),
                    'uploadAttachment' => route('admin.tickets.upload-attachment', $ticket->id),
                    'updateStatus' => route('admin.tickets.update-status', $ticket->id),
                    'assign' => route('admin.tickets.assign', $ticket->id),
                    'close' => route('admin.tickets.close', $ticket->id),
                    'reopen' => route('admin.tickets.reopen', $ticket->id),
                ],
            ]);

        return $this->generateForm();
    }

    /**
     * پاسخ به تیکت
     */
    public function reply(Request $request, int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $statusModel = $this->getTicketStatusModel();
        
        $ticket = $ticketModel::findOrFail($id);

        $request->validate([
            'message' => 'required|string|min:1',
            'status_id' => 'nullable|exists:ticket_status,id',
            'attachment' => 'nullable|file|max:10240',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . $file->getClientOriginalName();
            $attachmentPath = $file->storeAs('tickets', $filename, 'local');
        }

        $detail = $ticket->details()->create([
            'admin_id' => auth('admin')->id(),
            'message' => $request->input('message'),
            'attachment' => $attachmentPath ? basename($attachmentPath) : null,
            'status_id' => $request->input('status_id', $ticket->status_id),
        ]);

        if ($request->has('status_id')) {
            $status = $statusModel::find($request->input('status_id'));
            $ticket->update([
                'status_id' => $status->id,
                'admin_id' => auth('admin')->id(),
                'open' => !$status->isClosing(),
            ]);
        }

        $this->dispatchEvent('AdminReplyEvent', $ticket->fresh(['user', 'admin']));

        return response()->json([
            'success' => true,
            'message' => 'پاسخ با موفقیت ارسال شد',
            'data' => [
                'detail' => $detail->load(['admin']),
                'ticket' => $ticket->fresh(['status']),
            ],
        ]);
    }

    /**
     * آپلود فایل ضمیمه
     */
    public function uploadAttachment(Request $request, int $id): JsonResponse
    {
        $request->validate(['file' => 'required|file|max:10240']);

        try {
            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('tickets', $filename, 'local');

            return response()->json([
                'success' => true,
                'message' => 'فایل با موفقیت آپلود شد',
                'data' => [
                    'filename' => basename($path),
                    'url' => route('admin.tickets.attachment', basename($path)),
                    'size' => $file->getSize(),
                    'type' => $file->getMimeType(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطا در آپلود فایل: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * تغییر وضعیت تیکت
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $statusModel = $this->getTicketStatusModel();
        
        $ticket = $ticketModel::findOrFail($id);

        $request->validate(['status_id' => 'required|exists:ticket_status,id']);

        $status = $statusModel::find($request->input('status_id'));

        $ticket->update([
            'status_id' => $status->id,
            'open' => !$status->isClosing(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'وضعیت با موفقیت تغییر کرد',
            'data' => ['ticket' => $ticket->fresh(['status'])],
        ]);
    }

    /**
     * ارجاع تیکت به ادمین دیگر
     */
    public function assign(Request $request, int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $adminModel = $this->getAdminModel();
        
        $ticket = $ticketModel::findOrFail($id);

        $request->validate(['admin_id' => 'required|exists:admins,id']);

        $oldAdmin = $ticket->admin;
        $newAdmin = $adminModel::find($request->input('admin_id'));

        $ticket->update(['admin_id' => $request->input('admin_id')]);

        $ticket->details()->create([
            'admin_id' => null,
            'user_id' => null,
            'message' => "🔄 تیکت توسط پشتیبان ارجاع داده شد.",
            'attachment' => null,
            'status_id' => $ticket->status_id,
            'is_system' => true,
        ]);

        $this->dispatchEvent('TicketReferredEvent', $ticket->fresh(['user', 'admin']), $oldAdmin?->id, $newAdmin->id);

        return response()->json([
            'success' => true,
            'message' => 'تیکت با موفقیت ارجاع شد',
            'data' => ['ticket' => $ticket->fresh(['admin'])],
        ]);
    }

    /**
     * بستن تیکت
     */
    public function close(int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $ticket = $ticketModel::findOrFail($id);

        $closedStatusId = config('tickets.status.closed', 4);

        $ticket->details()->create([
            'admin_id' => null,
            'user_id' => null,
            'message' => "🔒 تیکت توسط پشتیبان بسته شد.",
            'attachment' => null,
            'status_id' => $closedStatusId,
            'is_system' => true,
        ]);

        $ticket->update([
            'status_id' => $closedStatusId,
            'open' => false,
        ]);

        $this->dispatchEvent('TicketClosedEvent', $ticket->fresh(['user', 'admin']));

        return response()->json([
            'success' => true,
            'message' => 'تیکت بسته شد',
        ]);
    }

    /**
     * بازکردن مجدد تیکت
     */
    public function reopen(int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $ticket = $ticketModel::findOrFail($id);

        $defaultStatusId = config('tickets.status.default', 1);

        $ticket->details()->create([
            'admin_id' => null,
            'user_id' => null,
            'message' => "🟢 تیکت توسط پشتیبان مجدداً باز شد.",
            'attachment' => null,
            'status_id' => $defaultStatusId,
            'is_system' => true,
        ]);

        $ticket->update([
            'status_id' => $defaultStatusId,
            'open' => true,
        ]);

        $this->dispatchEvent('TicketReopenedEvent', $ticket->fresh(['user', 'admin']));

        return response()->json([
            'success' => true,
            'message' => 'تیکت مجدداً باز شد',
        ]);
    }

    /**
     * سرو فایل‌های تیکت (ادمین می‌تونه همه فایل‌ها رو ببینه)
     */
    public function serveAttachment(string $filename)
    {
        $detailModel = $this->getTicketDetailModel();
        $detail = $detailModel::where('attachment', $filename)->first();

        if (!$detail) {
            abort(404, 'فایل یافت نشد');
        }

        $path = storage_path('app/private/tickets/' . $filename);

        if (!file_exists($path)) {
            abort(404, 'فایل یافت نشد');
        }

        return response()->file($path);
    }

    /**
     * 🎯 Helper برای dispatch کردن event ها
     */
    protected function dispatchEvent(string $eventName, ...$params): void
    {
        $eventNamespace = config('tickets.event_namespace', 'RMS\\Tickets\\Events');
        $eventClass = $eventNamespace . '\\' . $eventName;
        
        if (class_exists($eventClass)) {
            event(new $eventClass(...$params));
        }
    }
}

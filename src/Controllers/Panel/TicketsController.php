<?php

namespace RMS\Tickets\Controllers\Panel;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RMS\Core\Controllers\Admin\AdminController as PanelController;
use RMS\Core\Contracts\Filter\ShouldFilter;
use RMS\Core\Contracts\Form\HasForm;
use RMS\Core\Contracts\List\HasList;
use RMS\Core\Contracts\Stats\HasStats;
use RMS\Core\Data\Field;
use RMS\Core\Data\StatCard;
use RMS\Core\View\HelperList\Generator as ListGenerator;

/**
 * 🎫 کنترلر مدیریت تیکت‌ها در پنل کاربری
 */
class TicketsController extends PanelController implements HasList, HasForm, ShouldFilter, HasStats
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
        $sql->joins = [];

        $sql->where('a.user_id', Auth::guard('user')->id())
            ->leftJoin('departments', 'departments.id', '=', 'a.department_id')
            ->leftJoin('ticket_status', 'ticket_status.id', '=', 'a.status_id')
            ->addSelect('a.status_id', 'departments.name as department_name', 'ticket_status.color as status_color', 'ticket_status.name as status_name')
            ->orderByDesc('a.id');
    }

    public function getListFields(): array
    {
        return [
            Field::make('id')->withTitle('شناسه')->width('80px')->sortable(),
            Field::make('title')->withTitle('عنوان')->searchable()->sortable(),
            Field::make('department_name', 'departments.name')->withTitle('دپارتمان'),
            Field::make('status_name', 'ticket_status.name')->customMethod('renderStatus')->withTitle('وضعیت')->width('140px'),
            Field::date('created_at')->withTitle('تاریخ ایجاد')->sortable()->width('140px'),
        ];
    }

    protected function beforeGenerateList(ListGenerator &$generator): void
    {
        parent::beforeGenerateList($generator);
        $generator->removeActions('destroy');
        $generator->removeActions('edit');
    }

    public function getFieldsForm(): array
    {
        return [
            Field::string('title', 'عنوان تیکت')->required(),
        ];
    }

    public function create(Request $request)
    {
        $departmentModel = $this->getDepartmentModel();
        $departments = $departmentModel::where('active', 1)->get();

        $this->useUserTemplates();
        $this->view->setTpl('tickets::panel.create')
            ->withVariables(compact('departments'));

        return $this->generateForm();
    }

    /**
     * ذخیره تیکت جدید با AJAX
     */
    public function ajaxStore(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|min:5|max:191',
                'department_id' => 'required|exists:departments,id',
                'message' => 'required|string|min:10',
                'attachment' => 'nullable|file|max:10240',
            ]);

            DB::beginTransaction();

            $ticketModel = $this->getTicketModel();
            $ticket = $ticketModel::create([
                'user_id' => auth('user')->id(),
                'title' => $validated['title'],
                'department_id' => $validated['department_id'],
                'status_id' => 1,
                'open' => true,
            ]);

            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('tickets', $filename, 'local');
                $attachmentPath = basename($path);
            }

            $ticket->details()->create([
                'user_id' => auth('user')->id(),
                'message' => $validated['message'],
                'attachment' => $attachmentPath,
                'status_id' => $ticket->status_id,
            ]);

            DB::commit();

            $this->dispatchEvent('TicketCreatedEvent', $ticket->fresh(['user', 'department', 'status']));

            return response()->json([
                'success' => true,
                'message' => '✅ تیکت شما با موفقیت ثبت شد',
                'data' => [
                    'ticket_id' => $ticket->id,
                    'redirect_url' => route('panel.tickets.show', $ticket->id),
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => '❌ خطا در اعتبارسنجی',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => '❌ خطا در ثبت تیکت: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getStats(?Builder $query = null): array
    {
        try {
            $userId = auth('user')->id();
            $ticketModel = $this->getTicketModel();

            $openCount = $ticketModel::where('user_id', $userId)->where('open', true)->count();
            $closedCount = $ticketModel::where('user_id', $userId)->where('open', false)->count();
            $totalCount = $ticketModel::where('user_id', $userId)->count();

            return [
                StatCard::make('همه', (string)$totalCount)->withIcon('list')->withColor('primary'),
                StatCard::make('باز', (string)$openCount)->withIcon('folder-open')->withColor('info'),
                StatCard::make('بسته', (string)$closedCount)->withIcon('folder')->withColor('secondary'),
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

    public function rules(): array
    {
        return [
            'title' => 'required|string|min:5|max:191',
            'department_id' => 'required|exists:departments,id',
            'message' => 'required|string|min:10',
            'attachment' => 'nullable|file|max:10240',
        ];
    }

    public function show(Request $request, string|int $id)
    {
        $ticketModel = $this->getTicketModel();
        $ticket = $ticketModel::with(['user', 'admin', 'department', 'status', 'details.admin', 'details.user'])
            ->findOrFail($id);

        if ($ticket->user_id !== auth('user')->id()) {
            abort(403, 'غیرمجاز');
        }

        $this->useUserTemplates();
        $this->view->setTpl('tickets::panel.show')
            ->withCss('tickets.css')
            ->withJs('tickets.js')
            ->withVariables(compact('ticket'))
            ->withJsVariables([
                'ticketId' => $ticket->id,
                'apiEndpoints' => [
                    'reply' => route('panel.tickets.reply', $ticket->id),
                    'uploadAttachment' => route('panel.tickets.upload-attachment', $ticket->id),
                ],
            ]);

        return $this->generateForm();
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $ticket = $ticketModel::findOrFail($id);

        if ($ticket->user_id !== auth('user')->id()) {
            return response()->json(['success' => false, 'message' => 'غیرمجاز'], 403);
        }

        $request->validate([
            'message' => 'required|string|min:1',
            'attachment' => 'nullable|file|max:10240',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $filename = time() . '_' . $file->getClientOriginalName();
            $attachmentPath = $file->storeAs('tickets', $filename, 'local');
        }

        $detail = $ticket->details()->create([
            'user_id' => auth('user')->id(),
            'message' => $request->input('message'),
            'attachment' => $attachmentPath ? basename($attachmentPath) : null,
            'status_id' => 1,
        ]);

        $ticket->update(['status_id' => 1, 'open' => true]);

        $this->dispatchEvent('UserReplyEvent', $ticket->fresh(['user', 'admin']));

        return response()->json([
            'success' => true,
            'message' => 'پاسخ با موفقیت ارسال شد',
            'data' => [
                'detail' => $detail->load(['user']),
                'ticket' => $ticket->fresh(['status']),
            ],
        ]);
    }

    public function uploadAttachment(Request $request, int $id): JsonResponse
    {
        $ticketModel = $this->getTicketModel();
        $ticket = $ticketModel::findOrFail($id);

        if ($ticket->user_id !== auth('user')->id()) {
            return response()->json(['success' => false, 'message' => 'غیرمجاز'], 403);
        }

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
                    'url' => route('panel.tickets.attachment', basename($path)),
                    'size' => $file->getSize(),
                    'type' => $file->getMimeType(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'خطا در آپلود فایل'], 500);
        }
    }

    /**
     * سرو فایل‌های تیکت با بررسی دسترسی
     */
    public function serveAttachment(string $filename)
    {
        $detailModel = $this->getTicketDetailModel();
        $detail = $detailModel::where('attachment', $filename)->first();

        if (!$detail) {
            abort(404, 'فایل یافت نشد');
        }

        $ticket = $detail->ticket;

        if ($ticket->user_id !== auth('user')->id()) {
            abort(403, 'غیرمجاز');
        }

        $path = storage_path('app/private/tickets/' . $filename);

        if (!file_exists($path)) {
            abort(404, 'فایل یافت نشد');
        }

        return response()->file($path);
    }

    /**
     * 🔧 Helper methods
     */
    protected function getTicketModel(): string
    {
        return config('tickets.models.ticket', \RMS\Tickets\Models\Ticket::class);
    }

    protected function getTicketDetailModel(): string
    {
        return config('tickets.models.ticket_detail', \RMS\Tickets\Models\TicketDetail::class);
    }

    protected function getDepartmentModel(): string
    {
        return config('tickets.models.department', \App\Models\Department::class);
    }

    protected function dispatchEvent(string $eventName, ...$params): void
    {
        $eventNamespace = config('tickets.event_namespace', 'RMS\\Tickets\\Events');
        $eventClass = $eventNamespace . '\\' . $eventName;
        
        if (class_exists($eventClass)) {
            event(new $eventClass(...$params));
        }
    }
}

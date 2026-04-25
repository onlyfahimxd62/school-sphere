@php
    /** @var \App\Domains\Identity\Models\User|null $user */
    $user = auth()->user();
    $sections = config('navigation.tenant', [
        ['label' => __('Dashboard'), 'route' => 'tenant.dashboard', 'icon' => '🏠'],
        ['label' => __('Students'), 'route' => 'tenant.students.index', 'icon' => '👨‍🎓'],
        ['label' => __('Admissions'), 'route' => 'tenant.admissions.applications', 'icon' => '📝'],
        ['label' => __('Attendance'), 'route' => 'tenant.attendance.students', 'icon' => '✅'],
        ['label' => __('Exams'), 'route' => 'tenant.exams.index', 'icon' => '📊'],
        ['label' => __('Fees'), 'route' => 'tenant.fees.bills', 'icon' => '💰'],
        ['label' => __('HR'), 'route' => 'tenant.hr.employees', 'icon' => '👥'],
        ['label' => __('Payroll'), 'route' => 'tenant.payroll.payslips', 'icon' => '🧾'],
        ['label' => __('Library'), 'route' => 'tenant.library.books', 'icon' => '📚'],
        ['label' => __('Hostel'), 'route' => 'tenant.hostel.buildings', 'icon' => '🏠'],
        ['label' => __('Transport'), 'route' => 'tenant.transport.routes', 'icon' => '🚌'],
        ['label' => __('Inventory'), 'route' => 'tenant.inventory.items', 'icon' => '📦'],
        ['label' => __('LMS'), 'route' => 'tenant.lms.courses', 'icon' => '🎓'],
        ['label' => __('Notices'), 'route' => 'tenant.notices.index', 'icon' => '📢'],
        ['label' => __('Reports'), 'route' => 'tenant.reports.index', 'icon' => '📈'],
        ['label' => __('Settings'), 'route' => 'tenant.settings.index', 'icon' => '⚙️'],
    ]);
@endphp
<aside class="hidden lg:block w-60 shrink-0 border-r border-slate-200 bg-white p-4">
    <nav class="space-y-1 text-sm">
        @foreach ($sections as $section)
            @php
                $href = \Illuminate\Support\Facades\Route::has($section['route']) ? route($section['route']) : '#';
                $active = request()->routeIs($section['route']);
            @endphp
            <a href="{{ $href }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2 transition
                      {{ $active ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-700 hover:bg-slate-50' }}">
                <span class="text-base">{{ $section['icon'] }}</span>
                <span>{{ $section['label'] }}</span>
            </a>
        @endforeach
    </nav>
</aside>

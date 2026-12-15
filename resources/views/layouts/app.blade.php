<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'OMCMIS') }} - ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន របស់មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ</title>

    <!-- Theme Initialization Script (Prevents flash of wrong theme) -->
    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
            return isDark;
        }
    </script>

    <!-- Vite Assets / CSS & Bundled JS (Alpine, Chart.js, SweetAlert2, Local Fonts) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-canvas dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen selection:bg-electric selection:text-white transition-colors duration-200 relative overflow-x-hidden"
      x-data="{ sidebarOpen: false, sidebarCollapsed: false, darkMode: localStorage.getItem('color-theme') === 'dark' }">
    
    <!-- Ambient Glass Orbs in Background -->
    <div class="fixed top-0 left-1/4 w-96 h-96 bg-blue-500/10 dark:bg-blue-500/15 rounded-full blur-3xl pointer-events-none animate-pulse-glow"></div>
    <div class="fixed bottom-10 right-10 w-96 h-96 bg-sky-500/10 dark:bg-sky-500/15 rounded-full blur-3xl pointer-events-none animate-pulse-glow" style="animation-delay: 3s;"></div>

    <div class="min-h-screen flex bg-canvas dark:bg-slate-950 relative z-10">

        <!-- Mobile Sidebar Backdrop Overlay -->
        <div x-show="sidebarOpen"
             @click="sidebarOpen = false"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-35 lg:hidden"
             x-cloak>
        </div>

        <!-- Left Sidebar Navigation Component -->
        @include('layouts.sidebar')

        <!-- Main Layout Area (Top Header + Page Content) -->
        <div
            :class="{
                'lg:ml-64': !sidebarCollapsed,
                'lg:ml-20': sidebarCollapsed
            }"
            class="flex-1 flex flex-col min-w-0 transition-all duration-300 ease-in-out"
        >
            <!-- Top Header Bar Component -->
            @include('layouts.header')

            <!-- Page Heading (if provided) -->
            @if (isset($header))
            <header class="bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 shadow-2xs transition-colors">
                <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
            @endif

            <!-- Main Content Area -->
            @if (session('swal_alert'))
                @php($alert = session('swal_alert'))
                <div class="mb-5 p-4 rounded-2xl border text-xs sm:text-sm flex items-start gap-3 shadow-sm @if ($alert['alert'] === 'account_approved') bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 @elseif ($alert['alert'] === 'account_pending') bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-300 @elseif ($alert['alert'] === 'account_suspended') bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 @else bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 @endif" role="status">
                    <span class="font-semibold leading-relaxed">{{ $alert['text'] ?? '' }}</span>
                </div>
            @endif

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                @if (session('approved'))
                <div class="mb-5 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs sm:text-sm flex items-center gap-3 shadow-sm" role="status" data-account-approved>
                    <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                        <x-icon name="circle-check" class="w-5 h-5" />
                    </span>
                    <span class="font-semibold leading-relaxed">{{ session('approved') }}</span>
                </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Enhanced Global SweetAlert2 Handler (Local Vite Bundle with Safe Fallback) -->
    <script>
        (function () {
            // Helper to get active theme settings
            const isDark = () => document.documentElement.classList.contains('dark');
            const hasSwal = () => typeof window.Swal?.fire === 'function';

            window.getSwalTheme = function () {
                const dark = isDark();
                return {
                    background: dark ? '#0f172a' : '#ffffff',
                    color: dark ? '#f8fafc' : '#1e293b',
                    borderRadius: '1.25rem',
                    customClass: {
                        popup: 'font-sans border border-slate-200/80 dark:border-slate-800 shadow-2xl rounded-3xl',
                        title: 'font-sans font-extrabold text-base sm:text-lg text-slate-900 dark:text-white',
                        htmlContainer: 'font-sans text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed',
                        confirmButton: 'font-sans font-bold px-5 py-2.5 rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer text-xs sm:text-sm',
                        cancelButton: 'font-sans font-bold px-5 py-2.5 rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer text-xs sm:text-sm'
                    }
                };
            };

            // Global Centered Notification Alert Helper
            window.showToast = function (icon, title, timer = 2200) {
                if (!hasSwal()) {
                    return Promise.resolve();
                }

                const dark = isDark();
                return window.Swal.fire({
                    position: 'center',
                    icon: icon,
                    title: title,
                    showConfirmButton: false,
                    timer: timer,
                    timerProgressBar: true,
                    background: dark ? '#0f172a' : '#ffffff',
                    color: dark ? '#f8fafc' : '#1e293b',
                    borderRadius: '1.5rem',
                    customClass: {
                        popup: 'font-sans border border-slate-200/80 dark:border-slate-800 shadow-2xl rounded-3xl py-6 px-8',
                        title: 'font-sans font-bold text-base sm:text-lg text-slate-900 dark:text-white mt-2 leading-relaxed'
                    },
                    didOpen: (popup) => {
                        popup.addEventListener('mouseenter', window.Swal.stopTimer);
                        popup.addEventListener('mouseleave', window.Swal.resumeTimer);
                    }
                });
            };
            window.showAlert = window.showToast;

            // Global Confirmation Dialog Helper
            window.confirmDelete = function (callback, title, text) {
                const resolvedTitle = title || 'តើអ្នកពិតជាចង់លុបទិន្នន័យនេះមែនទេ?';
                const resolvedText = text || 'ទិន្នន័យដែលបានលុបមិនអាចទាញយកមកវិញបានទេ!';

                if (!hasSwal()) {
                    if (window.confirm(`${resolvedTitle}\n${resolvedText}`) && typeof callback === 'function') {
                        callback();
                    }
                    return;
                }

                const theme = window.getSwalTheme();
                window.Swal.fire({
                    title: resolvedTitle,
                    text: resolvedText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48', // Rose-600
                    cancelButtonColor: '#64748b',  // Slate-500
                    confirmButtonText: 'បាទ/ចាស, លុបទិន្នន័យ!',
                    cancelButtonText: 'បោះបង់',
                    reverseButtons: true,
                    ...theme
                }).then((result) => {
                    if (result.isConfirmed && typeof callback === 'function') {
                        callback();
                    }
                });
            };

            function confirmFormSubmission(e, form, swalOptions) {
                const fallbackMessage = `${swalOptions.title}\n${swalOptions.text}`;

                // Fail safely: never trap form submission if SweetAlert fails to initialize
                if (!hasSwal()) {
                    if (!window.confirm(fallbackMessage)) {
                        e.preventDefault();
                    } else {
                        form.dataset.confirmed = 'true';
                    }
                    return;
                }

                e.preventDefault();
                const theme = window.getSwalTheme();

                try {
                    window.Swal.fire({
                        showCancelButton: true,
                        cancelButtonColor: '#64748b', // Slate-500
                        cancelButtonText: 'បោះបង់',
                        reverseButtons: true,
                        ...swalOptions,
                        ...theme
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.dataset.confirmed = 'true';
                            form.submit();
                        }
                    }).catch(() => {
                        if (window.confirm(fallbackMessage)) {
                            form.dataset.confirmed = 'true';
                            form.submit();
                        }
                    });
                } catch (_) {
                    if (window.confirm(fallbackMessage)) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                // Event delegation for all form submissions across the application
                document.addEventListener('submit', function (e) {
                    const form = e.target;
                    if (!form || form.tagName !== 'FORM') return;

                    // 1. Skip if already confirmed or marked to bypass
                    if (form.dataset.confirmed === 'true' || form.hasAttribute('data-no-confirm')) {
                        return;
                    }

                    // 2. Skip GET forms (search, filter)
                    const formMethod = (form.getAttribute('method') || 'GET').toUpperCase();
                    if (formMethod === 'GET') {
                        return;
                    }

                    // 3. Skip logout and language switch forms
                    const formAction = form.getAttribute('action') || '';
                    if (formAction.includes('logout') || formAction.includes('lang')) {
                        return;
                    }

                    const methodInput = form.querySelector('input[name="_method"]');
                    const methodValue = methodInput ? methodInput.value.toUpperCase() : formMethod;

                    // 4. DELETE Form Confirmation
                    if (methodValue === 'DELETE') {
                        confirmFormSubmission(e, form, {
                            title: 'តើអ្នកពិតជាចង់លុបទិន្នន័យនេះមែនទេ?',
                            text: 'ទិន្នន័យដែលបានលុបមិនអាចទាញយកមកវិញបានទេ!',
                            icon: 'warning',
                            confirmButtonColor: '#e11d48', // Rose-600
                            confirmButtonText: 'បាទ/ចាស, លុបទិន្នន័យ!'
                        });
                        return;
                    }

                    const inputs = form.querySelectorAll('input:not([type="hidden"]), textarea, select');
                    if (inputs.length <= 1) {
                        return;
                    }

                    // 5. CREATE Form Confirmation (POST with multiple inputs)
                    if (!methodInput && formMethod === 'POST') {
                        confirmFormSubmission(e, form, {
                            title: 'តើអ្នកពិតជាចង់រក្សាទុកទិន្នន័យថ្មីនេះមែនទេ?',
                            text: 'សូមពិនិត្យព័ត៌មានឱ្យបានត្រឹមត្រូវមុននឹងរក្សាទុកចូលប្រព័ន្ធ!',
                            icon: 'question',
                            confirmButtonColor: '#0145F2', // Electric Blue
                            confirmButtonText: 'បាទ/ចាស, រក្សាទុក!',
                            cancelButtonText: 'ពិនិត្យឡើងវិញ'
                        });
                        return;
                    }

                    // 6. UPDATE / EDIT Form Confirmation (PUT/PATCH with multiple inputs)
                    if (methodValue === 'PUT' || methodValue === 'PATCH') {
                        confirmFormSubmission(e, form, {
                            title: 'តើអ្នកពិតជាចង់រក្សាទុកការកែប្រែនេះមែនទេ?',
                            text: 'ព័ត៌មានចាស់នឹងត្រូវធ្វើបច្ចុប្បន្នភាព!',
                            icon: 'info',
                            confirmButtonColor: '#0145F2', // Electric Blue
                            confirmButtonText: 'បាទ/ចាស, កែប្រែ!'
                        });
                    }
                });

                // Flash Toast Notifications from Server Session
                @if (session('success'))
                    window.showToast('success', @json(session('success')));
                @endif

                @if (session('error'))
                    window.showToast('error', @json(session('error')), 4500);
                @endif

                @if (session('warning'))
                    window.showToast('warning', @json(session('warning')), 4000);
                @endif

                @if (session('info'))
                    window.showToast('info', @json(session('info')));
                @endif

                // Account action feedback from the server (approve, suspend, activate).
                @if (session('swal'))
                    if (hasSwal()) {
                        window.Swal.fire({
                            confirmButtonColor: '#0145F2',
                            confirmButtonText: 'យល់ព្រម',
                            ...@json(session('swal')),
                            ...window.getSwalTheme()
                        });
                    }
                @endif

                @if (session('status'))
                    window.showToast('info', @json(session('status')));
                @endif

                // Form Validation Errors Modal
                @if ($errors->any())
                    if (hasSwal()) {
                        const theme = window.getSwalTheme();
                        window.Swal.fire({
                            icon: 'error',
                            title: 'មានបញ្ហាក្នុងការបញ្ចូលទិន្នន័យ!',
                            html: `<div class="text-left space-y-1.5 text-xs text-rose-600 dark:text-rose-400 font-medium">@foreach ($errors->all() as $error)<p class="flex items-start gap-1.5"><span class="shrink-0">•</span><span>{{ $error }}</span></p>@endforeach</div>`,
                            confirmButtonColor: '#0145F2',
                            confirmButtonText: 'យល់ព្រម',
                            ...theme
                        });
                    }
                @endif
            });
        })();
    </script>

</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#145f90">
    @include('partials.theme-script')
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}">
    <title>@yield('title', 'Dashboard') — Federal Manpower Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    @livewireStyles
</head>
<body
    class="portal-body"
    x-data="portalApp()"
    :class="{ 'nav-open': sidebarOpen, 'sidebar-collapsed': sidebarCollapsed }"
    @open-batch-clients="openBatchClients($event.detail.id, $event.detail.label)"
>
    <div class="portal-shell">
        @include('partials.sidebar')

        <div class="portal-main">
            @include('partials.header')
            <main class="portal-content">
                @yield('content')
            </main>
        </div>
    </div>

    <button
        class="nav-overlay"
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
        aria-label="Close navigation"
    ></button>

    @php
        $layoutCountryName = 'All countries';
        $layoutCountryFlag = asset('images/flags/world.svg');

        if (! empty($workspaceCountryId) && ! empty($countries)) {
            foreach ($countries as $country) {
                if ((int) $workspaceCountryId === (int) $country->id) {
                    $layoutCountryName = $country->name;
                    $layoutCountryFlag = $country->flagUrl();
                    break;
                }
            }
        }
    @endphp
    <script>
        /*
         * FAST SPA (no full page reload)
         *
         * Debug map:
         *   1. Wrong screen/title  → show()
         *   2. Wrong URL           → setUrl()
         *   3. Wrong count numbers → refreshStats() + ModuleStats.php
         *   4. First load from URL → DashboardController + show()
         */
        function portalApp() {
            return {
                sidebarOpen: false,
                sidebarCollapsed: false,
                profileOpen: false,
                darkMode: document.documentElement.dataset.theme === 'dark',

                screen: 'home',
                moduleKey: '',
                moduleTitle: '',
                moduleDescription: '',
                moduleIcon: '',
                features: [],
                featureKey: '',
                featureTitle: '',

                modules: @js($modulesMap ?? []),
                iconPaths: @js(\App\Support\PortalIcons::paths()),
                startModule: @js($startModule ?? ''),
                startFeature: @js($startFeature ?? ''),
                workspaceCountryId: @js($workspaceCountryId ? (int) $workspaceCountryId : null),
                workspaceCountryName: @js($layoutCountryName),
                workspaceCountryFlag: @js($layoutCountryFlag),
                countrySaving: false,

                navIcon(name) {
                    var path = this.iconPaths[name] || this.iconPaths.document || this.iconPaths.grid || '';

                    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
                },

                init() {
                    var self = this;

                    this.applyTheme(this.darkMode ? 'dark' : 'light', false);
                    this.loadSidebarCollapsed();

                    // Dashboard SPA only — profile page keeps its own URL
                    if (document.querySelector('.dashboard-view')) {
                        this.show(this.startModule, this.startFeature, false);
                        this.readStatusFromUrl();

                        window.addEventListener('popstate', function () {
                            self.showFromBrowserUrl();
                        });

                        document.addEventListener('livewire:initialized', function () {
                            self.refreshStats();
                        });

                        // Bell / other screens → navigate without reload
                        window.addEventListener('portal-go', function (event) {
                            var detail = event.detail || {};
                            var moduleKey = detail.module || '';
                            var featureKey = detail.feature || '';
                            var visitorId = detail.visitorId || null;

                            self.show(moduleKey, featureKey, true);

                            if (moduleKey === 'visitors' && featureKey === 'reminders' && visitorId) {
                                self.openVisitorReminderWhenReady(visitorId);
                            }
                        });

                        // After add/edit user, trade, company, etc. — refresh all selects
                        window.addEventListener('portal-data-changed', function () {
                            self.refreshAllLivewire();
                        });
                    }
                },

                refreshComponent(component) {
                    if (! component) {
                        return;
                    }

                    if (component.isLazy && ! component.hasBeenLazyLoaded) {
                        return;
                    }

                    if (component.$wire && typeof component.$wire.$refresh === 'function') {
                        component.$wire.$refresh();
                        return;
                    }

                    if (typeof component.$refresh === 'function') {
                        component.$refresh();
                    }
                },

                refreshLivewireIn(root) {
                    if (! root || ! window.Livewire || typeof Livewire.all !== 'function') {
                        return;
                    }

                    var app = this;

                    Livewire.all().forEach(function (component) {
                        try {
                            if (component && component.el && root.contains(component.el)) {
                                app.refreshComponent(component);
                            }
                        } catch (error) {
                        }
                    });
                },

                refreshVisibleLivewire() {
                    if (this.screen !== 'feature' || ! this.moduleKey || ! this.featureKey) {
                        return;
                    }

                    var panel = document.querySelector(
                        '.portal-screen[data-module="' + this.moduleKey + '"][data-feature="' + this.featureKey + '"]'
                    );

                    if (! panel || panel.querySelector('[x-intersect]')) {
                        return;
                    }

                    this.refreshLivewireIn(panel);
                },

                // After add/edit user, trade, company, etc. — reload mounted screens so selects stay fresh
                refreshAllLivewire() {
                    if (! window.Livewire || typeof Livewire.all !== 'function') {
                        return;
                    }

                    var app = this;

                    Livewire.all().forEach(function (component) {
                        try {
                            app.refreshComponent(component);
                        } catch (error) {
                        }
                    });
                },

                // -------------------------------------------------
                // MAIN FUNCTION — everything goes through here
                // moduleKey = '' means home
                // featureKey = '' means module dashboard
                // changeUrl = true updates the address bar (no reload)
                // -------------------------------------------------
                show(moduleKey, featureKey, changeUrl) {
                    var module;
                    var i;
                    var feature;
                    var path;

                    moduleKey = moduleKey || '';
                    featureKey = featureKey || '';

                    if (changeUrl === undefined) {
                        changeUrl = true;
                    }

                    // Profile (and other non-dashboard pages): full load into SPA
                    if (! document.querySelector('.dashboard-view')) {
                        path = '/dashboard';
                        if (moduleKey) {
                            path = path + '/' + moduleKey;
                            if (featureKey) {
                                path = path + '/' + featureKey;
                            }
                        }
                        window.location.href = path;
                        return;
                    }

                    // HOME
                    if (moduleKey === '' || !this.modules[moduleKey]) {
                        this.screen = 'home';
                        this.moduleKey = '';
                        this.moduleTitle = '';
                        this.moduleDescription = '';
                        this.moduleIcon = '';
                        this.features = [];
                        this.featureKey = '';
                        this.featureTitle = '';
                        this.sidebarOpen = false;
                        window.scrollTo(0, 0);
                        this.refreshStats();

                        if (changeUrl) {
                            this.setUrl();
                        }

                        return;
                    }

                    module = this.modules[moduleKey];

                    this.moduleKey = moduleKey;
                    this.moduleTitle = module.title;
                    this.moduleDescription = module.description;
                    this.moduleIcon = module.icon || '';
                    this.features = module.children ? module.children : [];
                    this.sidebarOpen = false;
                    window.scrollTo(0, 0);

                    // MODULE dashboard (no feature)
                    if (featureKey === '') {
                        this.screen = 'module';
                        this.featureKey = '';
                        this.featureTitle = '';
                        this.refreshStats();

                        if (changeUrl) {
                            this.setUrl();
                        }

                        return;
                    }

                    // FEATURE screen
                    feature = null;

                    for (i = 0; i < this.features.length; i++) {
                        if (this.features[i].key === featureKey) {
                            feature = this.features[i];
                            break;
                        }
                    }

                    if (!feature) {
                        // Unknown feature → show module dashboard
                        this.show(moduleKey, '', changeUrl);
                        return;
                    }

                    this.screen = 'feature';
                    this.featureKey = featureKey;
                    this.featureTitle = feature.label;
                    this.refreshStats();

                    if (changeUrl) {
                        this.setUrl();
                    }

                    var app = this;
                    this.$nextTick(function () {
                        window.dispatchEvent(new CustomEvent('portal-feature-shown', {
                            detail: {
                                module: moduleKey,
                                feature: featureKey,
                            },
                        }));
                        app.refreshVisibleLivewire();
                    });
                },

                // Address bar only (page does NOT reload)
                setUrl() {
                    var url = '{{ url('/dashboard') }}';

                    if (this.moduleKey !== '') {
                        url = url + '/' + this.moduleKey;
                    }

                    if (this.screen === 'feature' && this.featureKey !== '') {
                        url = url + '/' + this.featureKey;
                    }

                    history.pushState({}, '', url);
                },

                // Read /dashboard/clients/list from the browser
                showFromBrowserUrl() {
                    var parts = window.location.pathname.split('/');
                    var moduleKey = '';
                    var featureKey = '';
                    var i;

                    for (i = 0; i < parts.length; i++) {
                        if (parts[i] === 'dashboard') {
                            moduleKey = parts[i + 1] || '';
                            featureKey = parts[i + 2] || '';
                            break;
                        }
                    }

                    this.show(moduleKey, featureKey, false);
                    this.readStatusFromUrl();
                },

                // Tell Livewire to show counts for this module
                refreshStats() {
                    if (typeof Livewire === 'undefined') {
                        return;
                    }

                    Livewire.dispatch('refresh-module-stats', { key: this.moduleKey || '' });
                },

                // Buttons / clicks
                goHome() {
                    this.show('', '', true);
                },

                openModule(key) {
                    this.show(key, '', true);
                },

                goModule() {
                    this.show(this.moduleKey, '', true);
                },

                openFeature(key, options) {
                    options = options || {};

                    this.show(this.moduleKey, key, true);

                    // Status / batch card → filter All Clients list
                    if (this.moduleKey === 'clients' && key === 'list') {
                        this.filterClients(
                            options.processStatusId ? String(options.processStatusId) : '',
                            options.label || '',
                            options.batchId ? String(options.batchId) : '',
                            options.batchLabel || ''
                        );
                    }
                },

                openClientStat(stat) {
                    if (!stat || !stat.clickable) {
                        return;
                    }

                    this.openFeature('list', {
                        processStatusId: stat.process_status_id || '',
                        label: stat.label || '',
                    });
                },

                openBatchClients(batchId, label) {
                    this.moduleKey = 'clients';
                    this.openFeature('list', {
                        batchId: batchId || '',
                        batchLabel: label || '',
                    });
                },

                clientsListIsReady() {
                    var panel = document.querySelector('.portal-screen[data-module="clients"][data-feature="list"]');

                    return !!(panel && panel.querySelector('.master-page'));
                },

                remindersListIsReady() {
                    var panel = document.querySelector('.portal-screen[data-module="visitors"][data-feature="reminders"]');

                    return !!(panel && panel.querySelector('.master-page'));
                },

                openVisitorReminderWhenReady(visitorId) {
                    var app = this;
                    var tries = 0;

                    function tryOpen() {
                        if (app.remindersListIsReady() || tries >= 20) {
                            window.dispatchEvent(new CustomEvent('open-visitor-reminder', {
                                detail: { visitorId: visitorId },
                            }));
                            return;
                        }

                        tries++;
                        setTimeout(tryOpen, 150);
                    }

                    this.$nextTick(tryOpen);
                },

                sendClientFilters(statusId, label, batchId, batchLabel) {
                    window.dispatchEvent(new CustomEvent('clients-filter-status', {
                        detail: {
                            id: statusId || '',
                            label: label || '',
                        },
                    }));
                    window.dispatchEvent(new CustomEvent('clients-filter-batch', {
                        detail: {
                            id: batchId || '',
                            label: batchLabel || '',
                        },
                    }));
                },

                filterClients(statusId, label, batchId, batchLabel) {
                    if (batchLabel) {
                        this.featureTitle = batchLabel;
                    } else if (label) {
                        this.featureTitle = label;
                    }

                    var app = this;
                    var tries = 0;

                    function trySend() {
                        if (app.clientsListIsReady() || tries >= 20) {
                            app.sendClientFilters(statusId, label, batchId, batchLabel);
                            return;
                        }

                        tries++;
                        setTimeout(trySend, 150);
                    }

                    this.$nextTick(trySend);
                },

                setWorkspaceCountry(countryId) {
                    if (this.countrySaving) {
                        return;
                    }

                    var app = this;
                    var token = document.querySelector('meta[name="csrf-token"]');

                    this.countrySaving = true;

                    fetch('{{ route('workspace.country') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token ? token.getAttribute('content') : '',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            country_id: countryId || null,
                        }),
                    }).then(function (response) {
                        if (! response.ok) {
                            throw new Error('Country update failed');
                        }

                        return response.json();
                    }).then(function (data) {
                        app.workspaceCountryId = data.country_id || null;
                        app.workspaceCountryName = data.name || 'All countries';
                        app.workspaceCountryFlag = data.flag_url || '';
                        app.refreshStats();
                        app.refreshVisibleLivewire();
                    }).catch(function () {
                    }).finally(function () {
                        app.countrySaving = false;
                    });
                },

                readStatusFromUrl() {
                    var params;
                    var statusId;
                    var label;

                    if (this.moduleKey !== 'clients' || this.featureKey !== 'list') {
                        return;
                    }

                    params = new URLSearchParams(window.location.search);
                    statusId = params.get('status') || '';
                    label = params.get('label') || '';

                    if (statusId || label) {
                        this.filterClients(statusId, label);
                    }
                },

                toggleSidebar() {
                    if (window.innerWidth <= 820) {
                        this.sidebarOpen = !this.sidebarOpen;
                        return;
                    }

                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    this.saveSidebarCollapsed();
                },

                saveSidebarCollapsed() {
                    try {
                        localStorage.setItem('federal_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
                    } catch (error) {
                    }
                },

                loadSidebarCollapsed() {
                    try {
                        this.sidebarCollapsed = localStorage.getItem('federal_sidebar_collapsed') === '1';
                    } catch (error) {
                        this.sidebarCollapsed = false;
                    }
                },

                toggleTheme() {
                    this.darkMode = !this.darkMode;
                    this.applyTheme(this.darkMode ? 'dark' : 'light', true);
                },

                applyTheme(theme, persist) {
                    document.documentElement.dataset.theme = theme;
                    document.documentElement.style.colorScheme = theme;

                    var themeColor = document.querySelector('meta[name="theme-color"]');
                    if (themeColor) {
                        themeColor.setAttribute('content', theme === 'dark' ? '#0b1520' : '#145f90');
                    }

                    if (persist) {
                        try {
                            localStorage.setItem('federal_theme', theme);
                        } catch (error) {
                        }
                    }
                },

                pageTitle() {
                    if (window.location.pathname.indexOf('/profile') === 0) {
                        return 'My profile';
                    }

                    if (this.screen === 'feature') {
                        return this.featureTitle;
                    }

                    if (this.screen === 'module') {
                        return this.moduleTitle;
                    }

                    return 'Operations Overview';
                },
            };
        }
    </script>
    @include('partials.session-guard', ['loginUrl' => route('login')])
    @livewireScripts
</body>
</html>

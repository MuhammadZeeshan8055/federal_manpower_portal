@extends('layouts.portal')

@section('title', 'Operations Overview')

@section('content')

{{-- HOME: module cards --}}
<div class="dashboard-view" x-show="screen === 'home'">
    <section class="hero-card">
        <div class="hero-card__orb hero-card__orb--one"></div>
        <div class="hero-card__orb hero-card__orb--two"></div>
        <div class="hero-card__content">
            <p class="eyebrow"><span></span> FEDERAL MANPOWER OPERATIONS CENTER</p>
            <h2>Welcome back, {{ auth()->user()->name }}</h2>
        </div>
        <div class="hero-card__workday">
            <livewire:attendance.workday-card />
        </div>
    </section>

    <div class="module-grid">
        @forelse ($modules as $module)
            <button
                type="button"
                class="module-card"
                data-module="{{ $module['key'] }}"
                @click="openModule('{{ $module['key'] }}')"
            >
                <span class="module-card__icon">
                    @include('partials.module-art')
                </span>
                <span class="module-card__body">
                    <span class="module-card__title">{{ $module['title'] }}</span>
                    <span class="module-card__desc">{{ $module['description'] }}</span>
                </span>
                <span class="module-card__arrow" aria-hidden="true">
                    @include('partials.icon', ['name' => 'arrow'])
                </span>
            </button>
        @empty
            <article class="panel empty-card">
                <h3>No modules available</h3>
                <p>Your account has no feature permissions yet. Ask an admin to grant access.</p>
            </article>
        @endforelse
    </div>
</div>

{{-- MODULE: dashboard space reserved for future summaries and charts --}}
<div class="dashboard-view module-workspace" x-show="screen === 'module'" x-cloak>
    <section class="module-workspace__hero">
        <button type="button" class="text-button back-button" @click="goHome()">
            <span aria-hidden="true">&larr;</span> Back to overview
        </button>
        <p class="eyebrow"><span></span> MODULE</p>
        <h2 x-text="moduleTitle"></h2>
        <p x-text="moduleDescription"></p>
    </section>

    {{-- Numbers for the open module (Alpine tells Livewire which module via refresh-module-stats) --}}
    <livewire:module-summary-stats :module-key="$startModule" />

</div>

{{-- FEATURE screens --}}
<div class="dashboard-view" x-show="screen === 'feature'" x-cloak>
    <section class="feature-page-head">
        <button type="button" class="text-button back-button" @click="goModule()">
            <span aria-hidden="true">&larr;</span> Back to module
        </button>
        <p class="eyebrow"><span></span> FEATURE</p>
        <h2 x-text="featureTitle"></h2>
    </section>

    <div class="portal-screen" data-module="operations" data-feature="countries" x-show="moduleKey === 'operations' && featureKey === 'countries'">
        <livewire:operations.manage-countries lazy />
    </div>

    <div class="portal-screen" data-module="operations" data-feature="companies" x-show="moduleKey === 'operations' && featureKey === 'companies'">
        <livewire:operations.manage-companies lazy />
    </div>

    <div class="portal-screen" data-module="operations" data-feature="universities" x-show="moduleKey === 'operations' && featureKey === 'universities'">
        <livewire:operations.manage-universities lazy />
    </div>

    <div class="portal-screen" data-module="operations" data-feature="care_offs" x-show="moduleKey === 'operations' && featureKey === 'care_offs'">
        <livewire:operations.manage-care-offs lazy />
    </div>

    <div class="portal-screen" data-module="operations" data-feature="trades" x-show="moduleKey === 'operations' && featureKey === 'trades'">
        <livewire:operations.manage-trades lazy />
    </div>

    <div class="portal-screen" data-module="operations" data-feature="process_statuses" x-show="moduleKey === 'operations' && featureKey === 'process_statuses'">
        <livewire:operations.manage-process-statuses lazy />
    </div>

    <div class="portal-screen" data-module="clients" data-feature="create" x-show="moduleKey === 'clients' && featureKey === 'create'">
        <livewire:clients.client-bio-data-form lazy />
    </div>

    <div class="portal-screen" data-module="clients" data-feature="list" x-show="moduleKey === 'clients' && featureKey === 'list'">
        <livewire:clients.list-clients lazy />
    </div>

    <div class="portal-screen" data-module="clients" data-feature="batches" x-show="moduleKey === 'clients' && featureKey === 'batches'">
        <livewire:clients.manage-batches lazy />
    </div>

    <div class="portal-screen" data-module="clients" data-feature="documents" x-show="moduleKey === 'clients' && featureKey === 'documents'">
        <livewire:clients.list-client-documents lazy />
    </div>

    <div class="portal-screen" data-module="visitors" data-feature="list" x-show="moduleKey === 'visitors' && featureKey === 'list'">
        <livewire:visitors.manage-visitors lazy />
    </div>

    <div class="portal-screen" data-module="visitors" data-feature="reminders" x-show="moduleKey === 'visitors' && featureKey === 'reminders'">
        <livewire:visitors.manage-reminders lazy />
    </div>

    <div class="portal-screen" data-module="visitors" data-feature="enquiries" x-show="moduleKey === 'visitors' && featureKey === 'enquiries'">
        <livewire:visitors.manage-enquiries lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="office-settings" x-show="moduleKey === 'attendance' && featureKey === 'office-settings'">
        <livewire:attendance.office-settings lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="my-daily-attendance" x-show="moduleKey === 'attendance' && featureKey === 'my-daily-attendance'">
        <livewire:attendance.my-daily-attendance lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="my-loans" x-show="moduleKey === 'attendance' && featureKey === 'my-loans'">
        <livewire:attendance.my-staff-loans lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="staff-daily-attendance" x-show="moduleKey === 'attendance' && featureKey === 'staff-daily-attendance'">
        <livewire:attendance.staff-daily-attendance lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="apply-leave" x-show="moduleKey === 'attendance' && featureKey === 'apply-leave'">
        <livewire:attendance.apply-leave lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="leave-approvals" x-show="moduleKey === 'attendance' && featureKey === 'leave-approvals'">
        <livewire:attendance.leave-approvals lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="holidays" x-show="moduleKey === 'attendance' && featureKey === 'holidays'">
        <livewire:attendance.manage-holidays lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="salary-slips" x-show="moduleKey === 'attendance' && featureKey === 'salary-slips'">
        <livewire:attendance.manage-salary-slips lazy />
    </div>

    <div class="portal-screen" data-module="attendance" data-feature="staff-loans" x-show="moduleKey === 'attendance' && featureKey === 'staff-loans'">
        <livewire:attendance.manage-staff-loans lazy />
    </div>

    <div class="portal-screen" data-module="accounts" data-feature="payment_methods" x-show="moduleKey === 'accounts' && featureKey === 'payment_methods'">
        <livewire:accounts.manage-payment-methods lazy />
    </div>

    <div class="portal-screen" data-module="accounts" data-feature="payments" x-show="moduleKey === 'accounts' && featureKey === 'payments'">
        <livewire:accounts.manage-payments wire:key="accounts-payments-screen" lazy />
    </div>

    <div class="portal-screen" data-module="accounts" data-feature="protector_payments" x-show="moduleKey === 'accounts' && featureKey === 'protector_payments'">
        <livewire:accounts.manage-protector-payments wire:key="accounts-protector-payments-screen" lazy />
    </div>

    <div class="portal-screen" data-module="accounts" data-feature="reports" x-show="moduleKey === 'accounts' && featureKey === 'reports'">
        <livewire:accounts.accounts-reports lazy />
    </div>

    <div class="portal-screen" data-module="employers" data-feature="jobs" x-show="moduleKey === 'employers' && featureKey === 'jobs'">
        <livewire:employers.manage-jobs wire:key="employers-jobs-screen" lazy />
    </div>

    <div class="portal-screen" data-module="employers" data-feature="approvals" x-show="moduleKey === 'employers' && featureKey === 'approvals'">
        <livewire:employers.manage-employer-approvals lazy />
    </div>

    <div class="portal-screen" data-module="employers" data-feature="job-approvals" x-show="moduleKey === 'employers' && featureKey === 'job-approvals'">
        <livewire:employers.manage-job-approvals lazy />
    </div>

    <div class="portal-screen" data-module="tasks" data-feature="my" x-show="moduleKey === 'tasks' && featureKey === 'my'">
        <livewire:tasks.my-tasks lazy />
    </div>

    <div class="portal-screen" data-module="tasks" data-feature="list" x-show="moduleKey === 'tasks' && featureKey === 'list'">
        <livewire:tasks.manage-tasks lazy />
    </div>

    <div class="portal-screen" data-module="settings" data-feature="users" x-show="moduleKey === 'settings' && featureKey === 'users'">
        <livewire:settings.manage-users lazy />
    </div>

    <div
        class="module-placeholder__hero"
        x-show="!(moduleKey === 'operations' && ['countries', 'companies', 'universities', 'care_offs', 'trades', 'process_statuses'].includes(featureKey)) && !(moduleKey === 'clients' && ['create', 'list', 'batches', 'documents'].includes(featureKey)) && !(moduleKey === 'visitors' && ['list', 'reminders', 'enquiries'].includes(featureKey)) && !(moduleKey === 'attendance' && ['office-settings', 'my-daily-attendance', 'my-loans', 'staff-daily-attendance', 'apply-leave', 'leave-approvals', 'holidays', 'salary-slips', 'staff-loans'].includes(featureKey)) && !(moduleKey === 'accounts' && ['payments', 'protector_payments', 'payment_methods', 'reports'].includes(featureKey)) && !(moduleKey === 'employers' && ['jobs', 'approvals', 'job-approvals'].includes(featureKey)) && !(moduleKey === 'tasks' && ['my', 'list'].includes(featureKey)) && !(moduleKey === 'settings' && featureKey === 'users')"
    >
        <p>This screen will hold the real tools for this feature. Next steps will add forms and tables here.</p>
        <p class="muted">
            Module: <strong x-text="moduleKey"></strong>
            Â· Feature: <strong x-text="featureKey"></strong>
        </p>
    </div>
</div>

@endsection

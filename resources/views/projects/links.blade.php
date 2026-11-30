@extends('layouts.admin')

@section('page-title')
    {{ __('Project Links') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Project Links') }}</li>
@endsection

@section('action-button')
    @if (\Auth::user()->type == 'company' || \Auth::user()->isTester())
        <a href="{{ route('project-links.export', ['category' => $selectedCategory]) }}"
           class="btn btn-sm btn-primary"
           data-bs-toggle="tooltip"
           title="{{ __('Export') }} ({{ __($selectedCategory) }})"
           aria-label="{{ __('Export') }}">
            <i class="ti ti-file-export"></i>
        </a>
        <button type="button"
                class="btn btn-sm btn-primary"
                id="openAddProjectLinkBtn"
                data-bs-toggle="modal"
                data-bs-target="#projectLinkModal"
                title="{{ __('Add / Update Project Links') }}"
                aria-label="{{ __('Add / Update Project Links') }}">
            <i class="ti ti-plus"></i>
        </button>
    @endif
@endsection

@push('css-page')
<style>
    .hrm-tabs-nav { display: flex; gap: 8px; border-bottom: 2px solid #f1f5f9; margin-bottom: 18px; padding-bottom: 8px; flex-wrap: nowrap; overflow-x: auto; }
    .hrm-tab-btn { background: none; border: none; padding: 7px 14px; font-size: 0.82rem; font-weight: 700; color: #64748b; border-radius: 8px; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; white-space: nowrap; flex-shrink: 0; }
    .hrm-tab-btn.active { background: #eff6ff; color: #1e3a8a; }
    .hrm-tab-btn:hover:not(.active) { background: #f8fafc; color: #1e293b; }

    .hrm-modal .modal-content { border: none; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.15); overflow: hidden; }
    .hrm-modal .modal-header { background: linear-gradient(135deg, #001a3b, #1e3a8a); padding: 18px 22px; border: none; }
    .hrm-modal .modal-title { color: #fff; font-weight: 700; font-size: 1rem; display: flex; align-items: center; gap: 8px; }
    .hrm-modal .btn-close { filter: brightness(0) invert(1); }
    .hrm-modal .modal-body { padding: 22px; }
    .hrm-modal .modal-footer { padding: 14px 22px; background: #fafbfd; border-top: 1px solid #f1f5f9; }
    .hrm-modal-label { font-size: 0.78rem; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
    .hrm-modal-input { width: 100%; border: 2px solid #e8edf5; border-radius: 10px; padding: 9px 13px; font-size: 0.85rem; color: #1e293b; background: #fafbfd; outline: none; transition: all 0.2s; }
    .hrm-modal-input:focus { border-color: #001a3b; background: #fff; box-shadow: 0 0 0 4px rgba(0,26,59,0.08); }
    .hrm-modal-btn-cancel { background: #f1f5f9; color: #374151; border: none; border-radius: 10px; padding: 9px 20px; font-size: 0.84rem; font-weight: 600; }
    .hrm-modal-btn-submit { background: linear-gradient(135deg, #001a3b, #1e3a8a); color: #fff; border: none; border-radius: 10px; padding: 9px 22px; font-size: 0.84rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }

    /* Searchable Project Picker */
    .proj-picker-wrap { position: relative; }
    .proj-picker-trigger {
        width: 100%; border: 2px solid #e8edf5; border-radius: 10px; padding: 9px 13px;
        font-size: 0.85rem; color: #1e293b; background: #fafbfd; cursor: pointer;
        display: flex; align-items: center; justify-content: space-between; gap: 8px;
    }
    .proj-picker-dropdown {
        display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px);
        background: #fff; border: 1px solid #cbd5e1; border-radius: 12px;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14); z-index: 1080; overflow: hidden;
    }
    .proj-picker-dropdown.open { display: block; }
    .proj-picker-search {
        width: 100%; border: none; border-bottom: 1px solid #e2e8f0;
        padding: 9px 12px; font-size: 0.84rem; outline: none; background: #f8fafc;
    }
    .proj-picker-list { max-height: 210px; overflow-y: auto; }
    .proj-picker-item {
        padding: 8px 13px; font-size: 0.84rem; cursor: pointer;
        display: flex; align-items: center; justify-content: space-between;
        border-bottom: 1px solid #f8fafc;
    }
    .proj-picker-item:hover, .proj-picker-item.selected { background: #eff6ff; color: #1e3a8a; font-weight: 600; }
    .proj-picker-item.is-other { background: #f0fdf4; color: #166534; font-weight: 700; border-top: 1px solid #dcfce7; }
    .proj-picker-item.is-other:hover { background: #dcfce7; }
</style>
@endpush

@section('content')
<div class="hrm-tabs-nav">
    <a href="{{ route('project-links.index', ['category' => 'All']) }}"
       class="hrm-tab-btn {{ $selectedCategory === 'All' ? 'active' : '' }}">
        <i class="ti ti-list"></i> {{ __('All') }}
    </a>
    @foreach ($categories as $cat)
        <a href="{{ route('project-links.index', ['category' => $cat]) }}"
           class="hrm-tab-btn {{ $selectedCategory === $cat ? 'active' : '' }}">
            {{ __($cat) }}
        </a>
    @endforeach
</div>

<div class="row">
    <div class="col-xl-12">
        <div class="card border-0" style="border-radius:16px; border:1px solid #e8edf5 !important; box-shadow:0 2px 12px rgba(0,26,59,0.05);">
            <div class="card-header card-body table-border-style">
                <div class="table-responsive">
                    <table class="table" id="pc-dt-simple">
                        <thead>
                            <tr>
                                <th>{{ __('Project Name') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th>{{ __('Website URL') }}</th>
                                <th>{{ __('Dashboard URL') }}</th>
                                @if (\Auth::user()->type == 'company' || \Auth::user()->isTester())
                                    <th class="text-end">{{ __('Action') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold text-dark">
                                        {{ $row->project_name }}
                                        @if ($row->is_custom)
                                            <span class="badge bg-light text-secondary border ms-1" style="font-size:0.7rem;">{{ __('Other') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (!empty($row->category))
                                            <span class="badge" style="background:#eff6ff;color:#1e3a8a;font-weight:600;">{{ $row->category }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($row->website_url))
                                            <a href="{{ $row->website_url }}" target="_blank" class="text-primary">{{ $row->website_url }}</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($row->dashboard_url))
                                            <a href="{{ $row->dashboard_url }}" target="_blank" class="text-primary">{{ $row->dashboard_url }}</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    @if (\Auth::user()->type == 'company' || \Auth::user()->isTester())
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-primary edit-project-link-btn"
                                                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;"
                                                    data-choice="{{ $row->is_custom ? 'other' : $row->project_id }}"
                                                    data-link-id="{{ $row->link_id ?? '' }}"
                                                    data-name="{{ $row->project_name }}"
                                                    data-category="{{ $row->category ?? '' }}"
                                                    data-website="{{ $row->website_url ?? '' }}"
                                                    data-dashboard="{{ $row->dashboard_url ?? '' }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#projectLinkModal"
                                                    title="{{ __('Add / Edit Links') }}">
                                                <i class="ti ti-pencil"></i>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@if (\Auth::user()->type == 'company' || \Auth::user()->isTester())
<div class="modal fade hrm-modal" id="projectLinkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-link"></i> {{ __('Project Links') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="projectLinkForm" action="{{ route('project-links.store') }}" method="POST">
                @csrf
                <input type="hidden" name="project_choice" id="linkProjectChoice" required>
                <input type="hidden" name="link_id" id="linkRecordId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-briefcase"></i> {{ __('Project') }} <span class="text-danger">*</span></label>
                        <div class="proj-picker-wrap" id="projPickerWrap">
                            <div class="proj-picker-trigger" id="projPickerTrigger">
                                <span id="projPickerLabel" class="text-muted">{{ __('Select Project') }}</span>
                                <i class="ti ti-chevron-down"></i>
                            </div>
                            <div class="proj-picker-dropdown" id="projPickerDropdown">
                                <input type="text" class="proj-picker-search" id="projPickerSearch" placeholder="{{ __('Search project...') }}" autocomplete="off">
                                <div class="proj-picker-list" id="projPickerList">
                                    @foreach ($projects as $p)
                                        @php
                                            $pMeta = $rows->firstWhere('project_id', $p->id);
                                        @endphp
                                        <div class="proj-picker-item"
                                             data-choice="{{ $p->id }}"
                                             data-name="{{ $p->project_name }}"
                                             data-category="{{ $pMeta->category ?? '' }}"
                                             data-website="{{ $pMeta->website_url ?? $p->website_url ?? '' }}"
                                             data-dashboard="{{ $pMeta->dashboard_url ?? $p->dashboard_url ?? '' }}">
                                            <span>{{ $p->project_name }}</span>
                                        </div>
                                    @endforeach
                                    <div class="proj-picker-item is-other" data-choice="other" data-name="{{ __('Other (Custom Project)') }}">
                                        <span><i class="ti ti-plus me-1"></i>{{ __('Other (Enter Custom Name)') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="customProjectNameWrap">
                        <label class="hrm-modal-label"><i class="ti ti-edit"></i> {{ __('Custom Project Name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="custom_project_name" id="customProjectNameInput" class="hrm-modal-input" placeholder="{{ __('Enter project or site name...') }}">
                    </div>

                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-tag"></i> {{ __('Category') }}</label>
                        <select name="category" id="linkCategorySelect" class="hrm-modal-input">
                            <option value="">{{ __('Select Category') }}</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ __($cat) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-world"></i> {{ __('Website URL') }}</label>
                        <input type="url" name="website_url" id="linkWebsiteInput" class="hrm-modal-input" placeholder="https://example.com">
                    </div>
                    <div class="mb-1">
                        <label class="hrm-modal-label"><i class="ti ti-layout-dashboard"></i> {{ __('Dashboard URL') }}</label>
                        <input type="url" name="dashboard_url" id="linkDashboardInput" class="hrm-modal-input" placeholder="https://admin.example.com">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="hrm-modal-btn-cancel" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="hrm-modal-btn-submit"><i class="ti ti-check"></i> {{ __('Save Links') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('projectLinkForm');
    const choiceInput = document.getElementById('linkProjectChoice');
    const linkIdInput = document.getElementById('linkRecordId');
    const customWrap = document.getElementById('customProjectNameWrap');
    const customInput = document.getElementById('customProjectNameInput');
    const categorySelect = document.getElementById('linkCategorySelect');
    const webInput = document.getElementById('linkWebsiteInput');
    const dashInput = document.getElementById('linkDashboardInput');

    const trigger = document.getElementById('projPickerTrigger');
    const dropdown = document.getElementById('projPickerDropdown');
    const searchInput = document.getElementById('projPickerSearch');
    const labelEl = document.getElementById('projPickerLabel');
    const items = document.querySelectorAll('#projPickerList .proj-picker-item');

    function setSelection(choice, name, category, website, dashboard, linkId) {
        if (choiceInput) choiceInput.value = choice || '';
        if (linkIdInput) linkIdInput.value = linkId || '';

        if (labelEl) {
            if (choice === 'other') {
                labelEl.textContent = '{{ __("Other (Custom Project)") }}';
                labelEl.classList.remove('text-muted');
            } else if (choice) {
                labelEl.textContent = name || '{{ __("Select Project") }}';
                labelEl.classList.remove('text-muted');
            } else {
                labelEl.textContent = '{{ __("Select Project") }}';
                labelEl.classList.add('text-muted');
            }
        }

        if (customWrap && customInput) {
            if (choice === 'other') {
                customWrap.classList.remove('d-none');
                customInput.required = true;
                customInput.value = (name && name !== '{{ __("Other (Custom Project)") }}') ? name : '';
            } else {
                customWrap.classList.add('d-none');
                customInput.required = false;
                customInput.value = '';
            }
        }

        if (categorySelect) categorySelect.value = category || '';
        if (webInput) webInput.value = website || '';
        if (dashInput) dashInput.value = dashboard || '';
    }

    if (trigger && dropdown) {
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.classList.toggle('open');
            if (dropdown.classList.contains('open') && searchInput) {
                searchInput.value = '';
                items.forEach(it => it.style.display = 'flex');
                setTimeout(() => searchInput.focus(), 50);
            }
        });

        document.addEventListener('click', function (e) {
            const wrap = document.getElementById('projPickerWrap');
            if (wrap && !wrap.contains(e.target)) {
                dropdown.classList.remove('open');
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.toLowerCase().trim();
            items.forEach(function (item) {
                if (item.classList.contains('is-other')) {
                    item.style.display = 'flex';
                    return;
                }
                const txt = (item.getAttribute('data-name') || '').toLowerCase();
                item.style.display = txt.includes(q) ? 'flex' : 'none';
            });
        });
    }

    items.forEach(function (item) {
        item.addEventListener('click', function () {
            const ch = this.getAttribute('data-choice');
            setSelection(
                ch,
                ch === 'other' ? '' : this.getAttribute('data-name'),
                this.getAttribute('data-category') || '',
                this.getAttribute('data-website') || '',
                this.getAttribute('data-dashboard') || '',
                ''
            );
            if (dropdown) dropdown.classList.remove('open');
        });
    });

    const addBtn = document.getElementById('openAddProjectLinkBtn');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            setSelection('', '', '', '', '', '');
        });
    }

    document.querySelectorAll('.edit-project-link-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setSelection(
                this.getAttribute('data-choice'),
                this.getAttribute('data-name'),
                this.getAttribute('data-category'),
                this.getAttribute('data-website'),
                this.getAttribute('data-dashboard'),
                this.getAttribute('data-link-id')
            );
        });
    });

    if (form) {
        form.addEventListener('submit', function (e) {
            if (!choiceInput || !choiceInput.value) {
                e.preventDefault();
                alert('{{ __("Please select a project or Other.") }}');
            }
        });
    }
});
</script>
@endpush

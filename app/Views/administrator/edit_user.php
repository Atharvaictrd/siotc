
<?= $this->extend('layout/tempmain') ?>

<?= $this->section('content') ?>

<div id="content" class="app-content">

    <div class="panel panel-inverse">

        <div class="panel-heading">
            <h4 class="panel-title">Edit User</h4>
        </div>

        <div class="panel-body">

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success">
                    <?= esc(session()->getFlashdata('success')) ?>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger">
                    <?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <form method="post"
                  action="<?= base_url('update_user/' . $user->user_id) ?>">

                <?= csrf_field() ?>

                <?php if ($canEditUserDetails): ?>
                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Full Name</label>
                    <div class="col-md-6">
                        <input type="text"
                               name="full_name"
                               class="form-control"
                               value="<?= esc($user->full_name ?? '') ?>"
                               required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Email</label>
                    <div class="col-md-6">
                        <input type="email"
                               name="email"
                               class="form-control"
                               value="<?= esc($user->email ?? '') ?>"
                               required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Mobile</label>
                    <div class="col-md-6">
                        <input type="text"
                               name="mobile"
                               class="form-control"
                               maxlength="10"
                               value="<?= esc($user->mobile ?? '') ?>"
                               required>
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">New Password</label>
                    <div class="col-md-6">
                        <input type="password"
                               name="password"
                               class="form-control"
                               autocomplete="new-password"
                               placeholder="Leave blank to keep existing password">
                    </div>
                </div>

                <div class="row mb-3">
                    <label class="col-md-3 col-form-label">Address</label>
                    <div class="col-md-6">
                        <textarea name="address"
                                  class="form-control"
                                  rows="3"><?= esc($user->address ?? '') ?></textarea>
                    </div>
                </div>
                <?php endif; ?>

                <hr>

                <h5 class="mb-3">Role & Permissions</h5>

                <?php if ($canEditUserRole): ?>
                <div class="row mb-4">
                    <label class="col-md-3 col-form-label">Select Role</label>

                    <div class="col-md-6">
                        <select name="role_id"
                                id="role_id"
                                class="form-control"
                                onchange="loadRolePermissions(this.value)">

                            <option value="">No Role / Custom Permissions</option>

                            <?php foreach ($roles as $role): ?>
                                <option value="<?= $role['role_id'] ?>"
                                    <?= (isset($selectedRole) && $selectedRole == $role['role_id']) ? 'selected' : '' ?>>
                                    <?= esc($role['role_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                        <button type="button"
                                class="btn btn-sm btn-secondary mt-2"
                                onclick="loadRolePermissions(document.getElementById('role_id').value)">
                            Reset to Role Defaults
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <hr>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5><?= $canEditUserOverrides ? 'Individual Permissions' : 'Current Permissions' ?></h5>

                    <?php if ($canEditUserOverrides): ?>
                    <div class="d-flex align-items-center flex-wrap" style="margin-left:12px;">
                        <label style="margin:0 10px 0 0; white-space:nowrap;">
                            <input type="checkbox"
                                   id="select-all-permissions"
                                   aria-label="Select all permissions"
                                   style="margin-right:4px; vertical-align:middle;"
                                   onchange="setAllPermissions(this.checked)">
                            Select all permissions
                        </label>
                        <button type="button"
                                class="btn btn-sm btn-outline-danger"
                                style="margin-right:8px;"
                                onclick="setAllPermissions(false)">
                            Clear permissions
                        </button>
                        <button type="button"
                                id="toggle-all-groups"
                                class="btn btn-sm btn-outline-secondary"
                                onclick="toggleAllGroups()">
                            Expand all groups
                        </button>
                    </div>
                    <?php else: ?>
                    <button type="button"
                            id="toggle-all-groups"
                            class="btn btn-sm btn-outline-secondary"
                            onclick="toggleAllGroups()">
                        Expand all groups
                    </button>
                    <?php endif; ?>
                </div>

                <p class="text-muted">
                    <?php if ($canEditUserOverrides): ?>
                    Select the permissions this user should have.
                    These selections will override the role's default permissions.
                    <?php else: ?>
                    This user's effective permissions are shown below in read-only mode.
                    <?php endif; ?>
                </p>

                <?php
                $permissionMap = [];

                foreach ($permissions as $permission) {
                    $permissionMap[$permission['module_id']][$permission['action_name']]
                        = $permission['permission_id'];
                }

                $assignedPermissions = array_map(
                    'intval',
                    $assignedPermissions ?? []
                );

                $moduleMap = [];

                foreach (($moduleHierarchy ?? $modules) as $module) {
                    $moduleMap[(int) $module['module_id']] = $module;
                }

                $getModulePath = function ($module) use ($moduleMap) {
                    $path = [$module['module_name']];
                    $parentId = (int) ($module['parent_id'] ?? 0);

                    while ($parentId > 0 && isset($moduleMap[$parentId])) {
                        $parent = $moduleMap[$parentId];
                        array_unshift($path, $parent['module_name']);
                        $parentId = (int) ($parent['parent_id'] ?? 0);
                    }

                    return implode(' > ', $path);
                };

                $groupedModules = [];
                $feesReportChildren = [];
                $reportPageChildren = [];

                foreach ($modules as $module) {
                    $parentId = (int) ($module['parent_id'] ?? 0);

                    if (
                        isset($moduleMap[$parentId]) &&
                        ($moduleMap[$parentId]['module_key'] ?? '') === 'fees_report' &&
                        isset($permissionMap[$module['module_id']])
                    ) {
                        $feesReportChildren[] = $module;
                    }

                    if (
                        isset($moduleMap[$parentId]) &&
                        ($moduleMap[$parentId]['module_key'] ?? '') === 'fees_report_page' &&
                        isset($permissionMap[$module['module_id']])
                    ) {
                        $reportPageChildren[] = $module;
                    }
                }

                foreach ($modules as $module) {
                    if (
                        ($module['module_key'] ?? '') === 'dashboard' ||
                        empty($module['route'])
                    ) {
                        continue;
                    }

                    $moduleId = (int) $module['module_id'];
                    $parentId = (int) ($module['parent_id'] ?? 0);
                    $rootId = $moduleId;

                    while ($parentId > 0 && isset($moduleMap[$parentId])) {
                        $rootId = $parentId;
                        $parentId = (int) ($moduleMap[$parentId]['parent_id'] ?? 0);
                    }

                    if (!isset($moduleMap[$rootId])) {
                        continue;
                    }

                    $groupedModules[$moduleMap[$rootId]['module_name']][] = $module;
                }

                foreach ($groupedModules as $groupName => $groupModules) {
                    $branchGroups = [];

                    foreach ($groupModules as $module) {
                        $branchId = (int) $module['module_id'];
                        $parentId = (int) ($module['parent_id'] ?? 0);

                        while (
                            $parentId > 0 &&
                            isset($moduleMap[$parentId]) &&
                            (int) ($moduleMap[$parentId]['parent_id'] ?? 0) !== 0
                        ) {
                            $branchId = $parentId;
                            $parentId = (int) ($moduleMap[$parentId]['parent_id'] ?? 0);
                        }

                        $branchGroups[$branchId][] = $module;
                    }

                    foreach ($branchGroups as $branchId => $branchModules) {
                        $branchModuleMap = [];
                        foreach ($branchModules as $branchModule) {
                            $branchModuleMap[(int) $branchModule['module_id']] = $branchModule;
                        }

                        $orderedBranchModules = [];
                        $addedModuleIds = [];
                        $visitingModuleIds = [];
                        $addModuleWithParent = function ($branchModule) use (
                            &$addModuleWithParent,
                            &$orderedBranchModules,
                            &$addedModuleIds,
                            &$visitingModuleIds,
                            $branchModuleMap
                        ) {
                            $moduleId = (int) $branchModule['module_id'];
                            if (isset($addedModuleIds[$moduleId]) || isset($visitingModuleIds[$moduleId])) {
                                return;
                            }

                            $visitingModuleIds[$moduleId] = true;
                            $parentId = (int) ($branchModule['parent_id'] ?? 0);
                            if (isset($branchModuleMap[$parentId])) {
                                $addModuleWithParent($branchModuleMap[$parentId]);
                            }

                            unset($visitingModuleIds[$moduleId]);
                            $addedModuleIds[$moduleId] = true;
                            $orderedBranchModules[] = $branchModule;
                        };

                        foreach ($branchModules as $branchModule) {
                            $addModuleWithParent($branchModule);
                        }

                        $branchGroups[$branchId] = $orderedBranchModules;
                    }

                    $groupedModules[$groupName] = $branchGroups;
                }

                $actions = ['view', 'add', 'edit', 'delete'];
                ?>

                <div class="table-responsive mb-2">
                    <table class="table table-bordered mb-0">
                        <thead>
                            <tr>
                                <th>Module / Page</th>
                                <?php foreach ($actions as $action): ?>
                                    <th class="text-center"><?= ucfirst($action) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modules as $module): ?>
                                <?php if (($module['module_key'] ?? '') === 'dashboard'): ?>
                                    <tr>
                                        <td><?= esc($module['module_name']) ?></td>
                                        <?php foreach ($actions as $action): ?>
                                            <td class="text-center">
                                                <?php if (isset($permissionMap[$module['module_id']][$action])): ?>
                                                    <?php $permissionId = (int) $permissionMap[$module['module_id']][$action]; ?>
                                                    <?php if ($canEditUserOverrides): ?>
                                                    <input type="hidden" name="permission_ids[]" value="<?= $permissionId ?>">
                                                    <input type="hidden" name="permissions[]" value="<?= $permissionId ?>">
                                                    <?php endif; ?>
                                                    <input type="checkbox"
                                                           class="dashboard-permission-locked"
                                                           value="<?= $permissionId ?>"
                                                           checked
                                                           disabled
                                                           aria-label="<?= esc($module['module_name'] . ' ' . ucfirst($action), 'attr') ?>">
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($groupedModules)): ?>
                    <?php foreach ($groupedModules as $groupName => $groupModules): ?>
                        <div class="panel panel-default permission-group mb-2">
                            <div class="panel-heading" style="cursor:pointer" onclick="togglePermissionGroup(this)">
                                <i class="fa fa-folder text-warning"></i>
                                <strong><?= esc($groupName) ?></strong>
                                <span class="pull-right">
                                    <?php if ($canEditUserOverrides): ?>
                                    <label style="font-weight:normal; margin:0 4px 0 8px; white-space:nowrap;"
                                           onclick="event.stopPropagation()">
                                        <input type="checkbox"
                                               class="group-select-all"
                                               aria-label="Select all permissions for <?= esc($groupName, 'attr') ?>"
                                               style="margin-right:4px; vertical-align:middle;"
                                               onchange="selectPermissionGroup(this)">
                                        Select all
                                    </label>
                                    <?php endif; ?>
                                    &nbsp;
                                    <i class="fa fa-chevron-down group-arrow"></i>
                                </span>
                            </div>

                            <div class="panel-body group-content" style="display:none;padding:0">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>Module / Page</th>
                                                <?php foreach ($actions as $action): ?>
                                                    <th class="text-center">
                                                        <?php if ($canEditUserOverrides): ?>
                                                        <label style="white-space:nowrap;margin:0;">
                                                            <input type="checkbox"
                                                                   class="action-select-all"
                                                                   data-action="<?= $action ?>"
                                                                   aria-label="Select all <?= esc(ucfirst($action), 'attr') ?> permissions in this group"
                                                                   style="margin-right:4px;vertical-align:middle;"
                                                                   onchange="selectPermissionAction(this)">
                                                            <?= ucfirst($action) ?>
                                                        </label>
                                                        <?php else: ?>
                                                            <?= ucfirst($action) ?>
                                                        <?php endif; ?>
                                                    </th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($groupModules as $branchModules): ?>
                                                <?php foreach ($branchModules as $module): ?>
                                                    <?php
                                                    $rowsToRender = [$module];
                                                    if (($module['module_key'] ?? '') === 'fees_report') {
                                                        $rowsToRender = array_merge(
                                                            $rowsToRender,
                                                            $feesReportChildren,
                                                            $reportPageChildren
                                                        );
                                                    }
                                                    ?>
                                                    <?php foreach ($rowsToRender as $rowModule): ?>
                                                        <tr>
                                                            <td><?= esc($getModulePath($rowModule)) ?></td>
                                                            <?php foreach ($actions as $action): ?>
                                                                <td class="text-center">
                                                                    <?php if (isset($permissionMap[$rowModule['module_id']][$action])): ?>
                                                                        <?php $permissionId = (int) $permissionMap[$rowModule['module_id']][$action]; ?>
                                                                        <?php if ($canEditUserOverrides): ?>
                                                                        <input type="hidden" name="permission_ids[]" value="<?= $permissionId ?>">
                                                                        <?php endif; ?>
                                                                        <input type="checkbox"
                                                                               class="user-permission"
                                                                               data-action="<?= $action ?>"
                                                                               <?= $canEditUserOverrides ? 'name="permissions[]"' : 'disabled' ?>
                                                                               value="<?= $permissionId ?>"
                                                                               <?= in_array($permissionId, $assignedPermissions, true) ? 'checked' : '' ?>>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">-</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            <?php endforeach; ?>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endforeach; ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-warning">
                        No modules available.
                    </div>
                <?php endif; ?>

                <div class="mt-4 text-center">

                    <button type="submit" class="btn btn-primary">
                        Update User
                    </button>

                    <a href="<?= base_url('create_user') ?>"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                </div>

            </form>

        </div>
    </div>

</div>

<script>

function setAllPermissions(status) {
    document.querySelectorAll('.user-permission').forEach(function(box) {
        box.checked = status;
    });
    updatePermissionSelectionControls();
}

function updatePermissionSelectionControls() {
    const allBoxes = Array.from(document.querySelectorAll('.user-permission'));
    const checkedCount = allBoxes.filter(function(box) {
        return box.checked;
    }).length;
    const selectAll = document.getElementById('select-all-permissions');

    if (selectAll) {
        selectAll.checked = allBoxes.length > 0 && checkedCount === allBoxes.length;
        selectAll.indeterminate = checkedCount > 0 && checkedCount < allBoxes.length;
    }

    document.querySelectorAll('.permission-group').forEach(function(group) {
        const boxes = Array.from(group.querySelectorAll('.user-permission'));
        const selectedCount = boxes.filter(function(box) {
            return box.checked;
        }).length;
        const groupSelectAll = group.querySelector('.group-select-all');

        if (groupSelectAll) {
            groupSelectAll.checked = boxes.length > 0 && selectedCount === boxes.length;
            groupSelectAll.indeterminate = selectedCount > 0 && selectedCount < boxes.length;
        }

        group.querySelectorAll('.action-select-all').forEach(function(actionSelectAll) {
            const actionBoxes = boxes.filter(function(box) {
                return box.dataset.action === actionSelectAll.dataset.action;
            });
            const actionSelectedCount = actionBoxes.filter(function(box) {
                return box.checked;
            }).length;

            actionSelectAll.checked = actionBoxes.length > 0 && actionSelectedCount === actionBoxes.length;
            actionSelectAll.indeterminate = actionSelectedCount > 0 && actionSelectedCount < actionBoxes.length;
        });
    });
}

function selectPermissionAction(checkbox) {
    const group = checkbox.closest('.permission-group');
    const action = checkbox.dataset.action;

    group.querySelectorAll('.user-permission').forEach(function(box) {
        if (box.dataset.action === action) {
            box.checked = checkbox.checked;
        }
    });
    updatePermissionSelectionControls();
}

function selectPermissionGroup(checkbox) {
    const group = checkbox.closest('.permission-group');
    group.querySelectorAll('.user-permission').forEach(function(box) {
        box.checked = checkbox.checked;
    });
    updatePermissionSelectionControls();
}

function togglePermissionGroup(heading) {
    const content = heading.nextElementSibling;
    const arrow = heading.querySelector('.group-arrow');
    const isHidden = content.style.display === 'none';
    content.style.display = isHidden ? 'block' : 'none';

    if (arrow) {
        arrow.classList.toggle('fa-chevron-down', !isHidden);
        arrow.classList.toggle('fa-chevron-up', isHidden);
    }
    updateExpandAllButton();
}

function updateExpandAllButton() {
    const groups = Array.from(document.querySelectorAll('.permission-group'));
    const button = document.getElementById('toggle-all-groups');
    if (!button) {
        return;
    }

    const allExpanded = groups.length > 0 && groups.every(function(group) {
        return group.querySelector('.group-content').style.display !== 'none';
    });
    button.textContent = allExpanded ? 'Collapse all groups' : 'Expand all groups';
}

function toggleAllGroups() {
    const groups = document.querySelectorAll('.permission-group');
    const shouldExpand = Array.from(groups).some(function(group) {
        return group.querySelector('.group-content').style.display === 'none';
    });
    groups.forEach(function(group) {
        group.querySelector('.group-content').style.display = shouldExpand ? 'block' : 'none';
        const arrow = group.querySelector('.group-arrow');
        if (arrow) {
            arrow.classList.toggle('fa-chevron-down', !shouldExpand);
            arrow.classList.toggle('fa-chevron-up', shouldExpand);
        }
    });
    updateExpandAllButton();
}

function loadRolePermissions(roleId) {

    const checkboxes = document.querySelectorAll('.user-permission');

    checkboxes.forEach(function(box) {
        box.checked = false;
    });
    updatePermissionSelectionControls();

    if (!roleId) {
        return;
    }

    fetch("<?= base_url('get_role_permissions') ?>?role_id=" + encodeURIComponent(roleId))
        .then(response => {
            if (!response.ok) {
                throw new Error('Unable to load permissions');
            }
            return response.json();
        })
        .then(permissionIds => {

            checkboxes.forEach(function(box) {
                box.checked = permissionIds.includes(parseInt(box.value, 10));
            });
            updatePermissionSelectionControls();

        })
        .catch(error => {
            console.error(error);
            alert('Unable to load role permissions.');
        });
}

document.querySelectorAll('.user-permission').forEach(function(box) {
    box.addEventListener('change', updatePermissionSelectionControls);
});
updatePermissionSelectionControls();
updateExpandAllButton();

</script>

<?= $this->endSection() ?>

<?= $this->extend('layout/tempmain') ?>
<?= $this->section('content') ?>
<style>
    .menu-type-badge {
        background-color: #e0f2fe !important;
        color: #075985 !important;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 10px;
        border-radius: 4px;
        display: inline-block;
    }
</style>
<div id="content" class="app-content">
    <div class="container-fluid">

        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">Create Sidebar Menu</h4>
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

                <form action="<?= base_url('save_module_menu') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label>What Would You Like to Create?</label>
                            <select name="menu_type" id="menu_type"
                                    class="form-control" required>
                                <option value="">-- Select Menu Type --</option>
                                <option value="main">Main Section (Main Menu)</option>
                                <option value="parent">Parent Menu</option>
                                <option value="submenu">Submenu (Page Link)</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Select Parent Menu</label>
                            <select name="parent_id" id="parent_id"
                                    class="form-control">
                                <option value="">-- Select Parent Menu --</option>
                            </select>
                            <small class="text-muted">
                                Choose the parent according to the selected menu type.
                            </small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Menu Display Name</label>
                            <input type="text" name="module_name"
                                   class="form-control"
                                   placeholder="e.g. Student Enquiry"
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Page URL / Route</label>
                            <input type="text" name="route"
                                   class="form-control"
                                   placeholder="e.g. student_enquiry">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Menu Icon (FontAwesome Class)</label>
                            <input type="text" name="icon"
                                   class="form-control"
                                   value="fa fa-folder"
                                   placeholder="fa fa-folder">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Display Order</label>
                            <input type="number" name="sort_order"
                                   class="form-control" value="1">
                        </div>

                    </div>

                    <?php if ($canAddMenu): ?>
                        <button type="submit" class="btn btn-primary">
                            Create Menu
                        </button>
                    <?php endif; ?>

                </form>

            </div>
        </div>

        <!-- ALL SIDEBAR MENUS -->

        <?php
        $moduleMap = [];
        foreach ($modules as $module) {
            $moduleMap[$module['module_id']] = $module;
        }

        $getMenuType = function ($module) use ($moduleMap) {
            $parentId = (int) ($module['parent_id'] ?? 0);

            if ($parentId === 0) {
                return 'Main Section';
            }

            $parent = $moduleMap[$parentId] ?? null;

            if (!$parent || (int) ($parent['parent_id'] ?? 0) === 0) {
                return 'Parent Menu';
            }

            return 'Submenu';
        };

        $getParentName = function ($module) use ($moduleMap) {
            $parentId = (int) ($module['parent_id'] ?? 0);
            return $moduleMap[$parentId]['module_name'] ?? '-';
        };

        $sortByDisplayOrder = static function (&$items) {
            usort($items, static function ($a, $b) {
                $orderComparison = (int) ($a['sort_order'] ?? 0) <=> (int) ($b['sort_order'] ?? 0);
                if ($orderComparison !== 0) {
                    return $orderComparison;
                }

                return strcmp((string) ($a['module_name'] ?? ''), (string) ($b['module_name'] ?? ''));
            });
        };

        $modulesByParent = [];
        foreach ($modules as $module) {
            $parentId = (int) ($module['parent_id'] ?? 0);
            $modulesByParent[$parentId][] = $module;
        }

        foreach ($modulesByParent as &$childModules) {
            $sortByDisplayOrder($childModules);
        }
        unset($childModules);

        $sortedModules = [];
        $appendModuleHierarchy = static function ($parentId) use (&$appendModuleHierarchy, &$sortedModules, $modulesByParent) {
            foreach ($modulesByParent[$parentId] ?? [] as $module) {
                if (isset($sortedModules[(int) $module['module_id']])) {
                    continue;
                }

                $sortedModules[(int) $module['module_id']] = $module;
                $appendModuleHierarchy((int) $module['module_id']);
            }
        };

        $menuRoots = array_values(array_filter($modules, static function ($module) {
            return (int) ($module['parent_id'] ?? 0) === 0
                && (int) ($module['is_menu'] ?? 0) === 1;
        }));
        $sortByDisplayOrder($menuRoots);

        foreach ($menuRoots as $menuRoot) {
            $rootId = (int) $menuRoot['module_id'];
            if (!isset($sortedModules[$rootId])) {
                $sortedModules[$rootId] = $menuRoot;
            }
            $appendModuleHierarchy($rootId);
        }
        $sortedModules = array_values($sortedModules);
        ?>

        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">
                    All Sidebar Menus (<?= count($sortedModules) ?>)
                </h4>
            </div>

            <div class="panel-body table-responsive">

                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Menu Name</th>
                            <th>Menu Type</th>
                            <th>Parent Menu</th>
                            <th>URL / Route</th>
                            <th>Display Order</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($modules)): ?>

                            <?php foreach ($sortedModules as $module): ?>
                                <tr>
                                    <td><?= esc($module['module_id']) ?></td>

                                    <td>
                                        <?php
                                        $type = $getMenuType($module);
                                        $indent = $type === 'Submenu' ? '&nbsp;&nbsp;&nbsp;&nbsp;↳ ' :
                                                  ($type === 'Parent Menu' ? '&nbsp;↳ ' : '');
                                        ?>
                                        <?= $indent . esc($module['module_name']) ?>
                                    </td>

                                    <td>
<span class="badge menu-type-badge">
    <?= esc($type) ?>
</span>
                                    </td>

                                    <td><?= esc($getParentName($module)) ?></td>

                                    <td>
                                        <?= esc($module['route'] ?: 'Not applicable') ?>
                                    </td>

                                    <td><?= esc($module['sort_order']) ?></td>

                                    <td>
                                        <?php if ($canEditMenu): ?>
                                            <a href="<?= base_url('edit_module_menu/' . $module['module_id']) ?>"
                                               class="btn btn-sm btn-primary">
                                                <i class="fa fa-edit"></i> Edit
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($canDeleteMenu): ?>
                                            <form action="<?= base_url('delete_module_menu/' . $module['module_id']) ?>"
                                                  method="post"
                                                  style="display:inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this menu and its submenus?')">
                                                <?= csrf_field() ?>
                                                <button type="submit"
                                                        class="btn btn-sm btn-danger"
                                                        disabled    
                                                        title="Delete is temporarily disabled">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">
                                    No sidebar menus found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            </div>
        </div>


<!-- CUSTOM MENU LIST -->
<div class="panel panel-inverse mt-4">

    <div class="panel-heading">
        <h4 class="panel-title">
            Custom Menu List (<?= count($customMenus) ?>)
        </h4>
    </div>

    <div class="panel-body table-responsive">

        <table class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Menu Name</th>
                    <th>Route</th>
                    <th>Parent</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($customMenus)): ?>

                    <?php foreach ($customMenus as $index => $menu): ?>

                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= esc($menu['full_name'] ?: $menu['user_name']) ?>
                            </td>

                            <td><?= esc($menu['menu_name']) ?></td>

                            <td><?= esc($menu['route'] ?? '-') ?></td>

                            <td>
                                <?php
                                $parentName = '-';

                                foreach ($customMenus as $parent) {
                                    if (
                                        !empty($menu['parent_id']) &&
                                        (int) $parent['menu_id'] === (int) $menu['parent_id']
                                    ) {
                                        $parentName = $parent['menu_name'];
                                        break;
                                    }
                                }
                                ?>

                                <?= esc($parentName) ?>
                            </td>

                            <td><?= esc($menu['sort_order']) ?></td>

                            <td>
                                <?php if ($menu['status'] == 1): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($canEditMenu): ?>
                                    <a href="<?= base_url('edit_module_menu/' . $menu['menu_id']) ?>"
                                       class="btn btn-sm btn-info">
                                        Edit
                                    </a>
                                <?php endif; ?>

                                <?php if ($canDeleteMenu): ?>
                                    <form action="<?= base_url('delete_custom_menu/' . $menu['menu_id']) ?>"
                                          method="post"
                                          style="display:inline;"
                                          onsubmit="return confirm('Delete this menu and its submenus?')">

                                        <?= csrf_field() ?>

                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Delete
                                        </button>

                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center">
                            No custom menus found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
</div>


    </div>
</div>

<script>
const allModules = <?= json_encode($parentMenus) ?>;

allModules.sort((a, b) => {
    const aParentId = parseInt(a.parent_id || 0);
    const bParentId = parseInt(b.parent_id || 0);

    if (aParentId !== bParentId) {
        return aParentId - bParentId;
    }

    const aOrder = parseInt(a.sort_order || 0);
    const bOrder = parseInt(b.sort_order || 0);

    if (aOrder !== bOrder) {
        return aOrder - bOrder;
    }

    return String(a.module_name).localeCompare(String(b.module_name));
});

document.getElementById('menu_type').addEventListener('change', function () {

    const type = this.value;
    const parentSelect = document.getElementById('parent_id');

    parentSelect.innerHTML = '';

    if (type === 'main') {
        parentSelect.innerHTML =
            '<option value="">Main Section (No Parent)</option>';
        parentSelect.disabled = true;
        return;
    }

    parentSelect.disabled = false;

    parentSelect.innerHTML =
        '<option value="">-- Select Parent Menu --</option>';

    allModules.forEach(module => {

        const parentId = parseInt(module.parent_id || 0);

        let allowed = false;

        if (type === 'parent' && parentId === 0) {
            allowed = true;
        }

        if (type === 'submenu' && parentId !== 0) {
            const grandParent = allModules.find(
                item => parseInt(item.module_id) === parentId
            );

            allowed = grandParent &&
                      parseInt(grandParent.parent_id || 0) === 0;
        }

        if (allowed) {
            const option = document.createElement('option');
            option.value = module.module_id;
            option.textContent = type === 'submenu'
                ? '↳ ' + module.module_name
                : module.module_name;
            parentSelect.appendChild(option);
        }
    });
});
</script>

<?= $this->endSection() ?>

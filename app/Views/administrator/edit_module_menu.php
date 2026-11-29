
<?= $this->extend('layout/tempmain') ?>
<?= $this->section('content') ?>

<div id="content" class="app-content">
    <div class="container-fluid">

        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">Edit Sidebar Menu</h4>
            </div>

            <div class="panel-body">

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger">
                        <?= esc(session()->getFlashdata('error')) ?>
                    </div>
                <?php endif; ?>

                <?php
                $currentParentId = (int)($module['parent_id'] ?? 0);

                if ($currentParentId === 0) {
                    $menuType = 'main';
                } else {
                    $parent = null;

                    foreach ($parentMenus as $item) {
                        if ((int)$item['module_id'] === $currentParentId) {
                            $parent = $item;
                            break;
                        }
                    }

                    $menuType = (!$parent || (int)($parent['parent_id'] ?? 0) === 0)
                        ? 'parent'
                        : 'submenu';
                }
                ?>

                <form method="post"
                      action="<?= base_url('update_module_menu/' . $module['module_id']) ?>">

                    <?= csrf_field() ?>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label>What Would You Like to Create?</label>
                            <select name="menu_type" id="menu_type"
                                    class="form-control" required>
                                <option value="main" <?= $menuType === 'main' ? 'selected' : '' ?>>
                                    Main Section
                                </option>
                                <option value="parent" <?= $menuType === 'parent' ? 'selected' : '' ?>>
                                    Parent Menu
                                </option>
                                <option value="submenu" <?= $menuType === 'submenu' ? 'selected' : '' ?>>
                                    Submenu
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Select Parent Menu</label>
                            <select name="parent_id" id="parent_id" class="form-control">
                                <option value="">-- Select Parent Menu --</option>

                                <?php foreach ($parentMenus as $item): ?>
                                    <?php
                                    $level = (int)($item['parent_id'] ?? 0) === 0
                                        ? 'main'
                                        : 'parent';

                                    if ($item['module_id'] == $module['module_id']) {
                                        continue;
                                    }
                                    ?>

                                    <option value="<?= $item['module_id'] ?>"
                                            data-level="<?= $level ?>"
                                        <?= $currentParentId === (int)$item['module_id'] ? 'selected' : '' ?>>
                                        <?= esc($item['module_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Menu Display Name</label>
                            <input type="text" name="module_name"
                                   class="form-control"
                                   value="<?= esc($module['module_name']) ?>"
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Page URL / Route</label>
                            <input type="text" name="route"
                                   class="form-control"
                                   value="<?= esc($module['route'] ?? '') ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Menu Icon</label>
                            <input type="text" name="icon"
                                   class="form-control"
                                   value="<?= esc($module['icon'] ?? 'fa fa-folder') ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label>Display Order</label>
                            <input type="number" name="sort_order"
                                   class="form-control"
                                   value="<?= esc($module['sort_order']) ?>">
                        </div>

                    </div>

                    <button type="submit" class="btn btn-success">
                        Update Menu
                    </button>

                    <a href="<?= base_url('create_menu') ?>"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                </form>
            </div>
        </div>

    </div>
</div>

<script>
const menuType = document.getElementById('menu_type');
const parentSelect = document.getElementById('parent_id');

function filterParents() {
    const type = menuType.value;

    Array.from(parentSelect.options).forEach(option => {
        if (!option.value) return;

        const level = option.dataset.level;

        option.hidden = !(
            (type === 'parent' && level === 'main') ||
            (type === 'submenu' && level === 'parent')
        );
    });

    if (type === 'main') {
        parentSelect.value = '';
        parentSelect.disabled = true;
    } else {
        parentSelect.disabled = false;

        if (parentSelect.selectedOptions[0]?.hidden) {
            parentSelect.value = '';
        }
    }
}

menuType.addEventListener('change', filterParents);
filterParents();
</script>

<?= $this->endSection() ?>

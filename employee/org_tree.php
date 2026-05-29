<?php
// employee/org_tree.php - Read-only Org Chart for Employees
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireEmployee();

include_once '../includes/header.php';
?>

<script src="https://cdn.balkan.app/orgchart.js"></script>

<div class="page-header" style="background: white; padding: 25px; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); margin-bottom: 25px;">
    <h1>Organization Tree</h1>
    <p style="color: var(--text-muted); margin-top: 5px;">Explore the company hierarchy and team structure</p>
</div>

<div class="card-table" style="padding: 20px; position: relative; height: 750px; background: white; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
    <div id="tree" style="width:100%; height:700px;"></div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    fetch(ajaxUrl('ajax/get_org_chart_data.php'))
        .then(r => r.json())
        .then(data => {
            new OrgChart(document.getElementById("tree"), {
                template: "olivia",
                enableSearch: true,
                mouseWheel: OrgChart.action.zoom,
                interactive: false,
                nodeMenu: null,
                nodeBinding: {
                    field_0: "name",
                    field_1: "title",
                    img_0: "img"
                },
                nodes: data
            });
        });
});
</script>

<style>
#tree > svg { background-color: #fff; border-radius: 12px; }
.node { cursor: default !important; }
</style>

<?php include_once '../includes/footer.php'; ?>

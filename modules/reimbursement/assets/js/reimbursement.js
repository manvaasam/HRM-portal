$(document).ready(function() {
    if ($('#myClaimsList').length) {
        loadMyClaims();
    }
    if ($('#allClaimsList').length) {
        loadAllClaims();
    }

    // Submit Reimbursement Form
    $('#claimForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Submitting...');

        $.ajax({
            url: ajaxUrl('modules/reimbursement/api/add_reimbursement'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showToast(response.message);
                    $('#claimForm')[0].reset();
                    loadMyClaims();
                } else {
                    showToast(response.message, 'error');
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('Submit Claim');
            }
        });
    });
});

function loadMyClaims() {
    $.ajax({
        url: ajaxUrl('modules/reimbursement/api/get_my_reimbursements'),
        type: 'GET',
        success: function(response) {
            if (response.success) {
                renderClaimsTable(response.claims, '#myClaimsList', false);
            }
        }
    });
}

function loadAllClaims(status = '') {
    $('.filter-tab').removeClass('active');
    $(`.filter-tab[onclick*="'${status}'"]`).addClass('active');

    $.ajax({
        url: ajaxUrl('modules/reimbursement/api/admin/get_all_reimbursements'),
        type: 'GET',
        data: { status: status },
        success: function(response) {
            if (response.success) {
                renderClaimsTable(response.claims, '#allClaimsList', true);
            }
        }
    });
}

function renderClaimsTable(claims, targetId, isAdmin) {
    const list = $(targetId);
    let html = '';

    if (claims.length === 0) {
        // DataTables will natively show the empty message
    } else {
        claims.forEach(c => {
            const statusBadge = `<span class="badge badge-${c.status}">${c.status}</span>`;
            const billLink = c.bill_file ? `<a href="${url('uploads/reimbursements/' + c.bill_file)}" target="_blank" class="file-link"><i class="fas fa-file-alt"></i> View</a>` : 'No file';
            
            let actions = '';
            if (isAdmin && c.status === 'pending') {
                actions = `
                    <div class="admin-actions">
                        <button class="btn btn-primary btn-sm" onclick="openReviewModal(${c.id}, 'approved')">Approve</button>
                        <button class="btn btn-danger btn-sm" onclick="openReviewModal(${c.id}, 'rejected')">Reject</button>
                    </div>
                `;
            }

            const escapedDesc = (c.description || '-').replace(/'/g, "\\'").replace(/"/g, "&quot;");

            html += `
                <tr>
                    ${isAdmin ? `<td style="white-space: nowrap;"><strong>${c.first_name} ${c.last_name}</strong></td>` : ''}
                    <td style="white-space: nowrap;"><strong>₹${parseFloat(c.amount).toLocaleString()}</strong></td>
                    <td style="white-space: nowrap;">${c.expense_type}</td>
                    <td style="white-space: nowrap;">${c.expense_date}</td>
                    <td>${statusBadge}</td>
                    <td><div class="description-cell" onclick="viewDescription('${escapedDesc}')" title="Click to view full description">${c.description || '-'}</div></td>
                    <td style="white-space: nowrap;">${billLink}</td>
                    <td style="white-space: nowrap;">${isAdmin ? actions : (c.admin_remark || '-')}</td>
                </tr>
            `;
        });
    }
    
    if ($.fn.DataTable.isDataTable('#reimbursementTable')) {
        $('#reimbursementTable').DataTable().destroy();
    }
    
    list.html(html);

    if (claims.length > 0) {
        $('#reimbursementTable').DataTable({
            "pageLength": 10,
            "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
            "language": { "search": "", "searchPlaceholder": "Search..." },
            "autoWidth": false
        });
    }
}

// Admin Modal Logic
let currentClaimId = null;
let currentActionStatus = '';

function openReviewModal(id, status) {
    currentClaimId = id;
    currentActionStatus = status;
    $('#modalActionTitle').text(status.charAt(0).toUpperCase() + status.slice(1));
    $('#remarkModal').css('display', 'flex');
}

function closeReviewModal() {
    $('#remarkModal').hide();
    $('#adminRemarkInput').val('');
}

function submitReview() {
    const remark = $('#adminRemarkInput').val();
    const btn = $('#submitReviewBtn');
    btn.prop('disabled', true).text('Updating...');

    $.ajax({
        url: ajaxUrl('modules/reimbursement/api/admin/update_reimbursement_status'),
        type: 'POST',
        data: {
            id: currentClaimId,
            status: currentActionStatus,
            admin_remark: remark
        },
        success: function(response) {
            if (response.success) {
                showToast(response.message);
                closeReviewModal();
                loadAllClaims();
            } else {
                showToast(response.message, 'error');
                btn.prop('disabled', false).text('Confirm');
            }
        }
    });
}

function viewDescription(text) {
    $('#descText').text(text);
    $('#viewDescModal').css('display', 'flex');
}

function closeDescModal() {
    $('#viewDescModal').hide();
}

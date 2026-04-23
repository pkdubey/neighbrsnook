// public/js/members/member_details.js

$(document).ready(function() {
    $('.popup-link').magnificPopup({ type: 'image', gallery: { enabled: true } });

    document.querySelectorAll(".edit-btn").forEach(function(btn) {
        btn.addEventListener("click", function() {
            const td = btn.closest('td');
            const view = td.querySelector('.view-mode');
            const form = td.querySelector('.edit-form');
            if (!form || !view) return;
            view.classList.toggle('hidden');
            form.classList.toggle('hidden');
            btn.classList.toggle('hidden');
        });
    });

    $('#neighborhood-dropdown').on('change', function() {
        $.ajax({
            url: MEMBER_AJAX_URL,
            method: "POST",
            data: {
                n_id: $(this).val(),
                user_id: MEMBER_USER_ID,
                _token: CSRF_TOKEN
            },
            success: function(response) {
                let html = '<ul>';
                if (response.nearby.length > 0) {
                    response.nearby.forEach(function(item) {
                        html += '<li>' + (item.default_nearby?.name ?? 'Unknown') + '</li>';
                    });
                } else {
                    html = '<span class="text-gray-500 italic">No default nearby neighborhoods</span>';
                }
                html += '</ul>';
                $('#nearby-neighborhoods-list').html(html);
            }
        });
    });
});

function initMap() {
    const map = new google.maps.Map(document.getElementById("map"), {
        center: { lat: parseFloat(MEMBER_LAT), lng: parseFloat(MEMBER_LNG) },
        zoom: 14,
    });

    if (MEMBER_LAT && MEMBER_LNG) {
        const marker = new google.maps.Marker({
            position: { lat: parseFloat(MEMBER_LAT), lng: parseFloat(MEMBER_LNG) },
            map: map,
            title: MEMBER_AREA
        });
    }
}

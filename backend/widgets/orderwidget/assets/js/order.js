$(document).ready(function () {
    let tbody = $('#porduct-order-table').children('tbody');

    $("#save-product-order").on("click", function (e) {
        e.preventDefault();
        $.post("ajax/test.html", function (data) {
            $(".result").html(data);
        });
        tbody.append('<tr><td> as</td><td> as</td><td> as</td><td> as</td><td> as</td><td> as</td><td> as</td><td> as</td></tr>');
    });

});
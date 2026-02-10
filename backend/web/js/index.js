$(document).ready(function () {

    $('table').on('dblclick', 'tr', function () {
        var editButton = $(this).find('a.btn.btn-outline-primary').not(".allocation-btn");

        if (editButton.length > 0) {

            if (editButton.href != '#') {
                window.location.href = editButton[0].href;
            }

            editButton.click();
        }
    });

    $("#contracts_show").on("click", function (e) {
        $(".contracts_container").toggleClass("d-none");
    });

    $("#payments_show").on("click", function (e) {
        $(".payments_container").toggleClass("d-none");
    });

    $(document).on("click", ".update-payment", function (e) {
        let payment_id = $(this).data('attr-payment_id');

        $.ajax({
            url: 'edit-payment?id=' + payment_id,
            success: function (response) {
                $("#paymentFormModal").modal("show")
                    .find(".modal-contain-payment")
                    .html(response);
            }
        })
    });
    $(document).on("click", ".update-contract", function (e) {
        let contract_id = $(this).data('attr-contract_id');

        $.ajax({
            url: 'edit-contract?id=' + contract_id,
            success: function (response) {
                $("#contractFormModal").modal("show")
                    .find(".modal-contain-contract")
                    .html(response);
            }
        })
    });

    $(document).on("click", ".update-product", function (e) {
        let payment_id = $(this).data('attr-product_id');

        $.ajax({
            url: 'edit-product?id=' + payment_id,
            success: function (response) {
                $("#productFormModal").modal("show")
                    .find(".modal-contain-product")
                    .html(response);
            }
        })
    });

    /*
    $('#modal-add-product').keydown(function (e) {
        if (e.keyCode == 13) {
            e.preventDefault();

            $.pjax.reload({ container: '#add-to-order' });

            $.ajax({
                url: 'add-to-order',
                type: 'POST',
                data: $('#add-product-form').serialize(),
                success: function (response) {
                    alert('Товар успешно добавлен!!!');

                    getSummaryAjax();
                    $.pjax.reload({ container: '#order-products' });
                },
                error: function (xhr, status, error) {
                    // Обработка ошибки
                    console.log(xhr.responseText);
                }
            });
        }
    });
     */


    var priceResponse = null;
    var pricePerPieceResponse = null;
    var square = null;

    $(document).on("change", '#price-list-id', function (e) {
        //let id = $(this).select2("data")[0].id;

        let id = $(this).val();

        //alert('id');
        //alert(id);

        $.ajax({
            url: 'full-price-list-price',
            type: 'POST',
            data: {
                id: id
            },
            success: function (response) {
                // Обработка успешного ответа от сервера
                if (response) {
                    var splitter = response.split(';');
                    priceResponse = splitter[0];
                    pricePerPieceResponse = splitter[1];

                    //alert('priceResponse');
                    //alert(priceResponse);

                    if ($('#price-id').val() && square) {
                        $('#price-id').val(priceResponse * square);
                    }

                }
            },
            error: function (xhr, status, error) {
                // Обработка ошибки
                console.log(xhr.responseText);
            }
        });

    });

    $(document).on('click', '#productFormModalBtn, .update-product', function(){
        setTimeout(function(){
            $('#price-list-id').trigger('change');
            //alert(priceResponse);
        }, 1200);
    });


    $(document).on("input", '#width, #height, #productinorder-count', function () {
        let width = parseFloat($('#width').val());
        let height = parseFloat($('#height').val());
        let quantity = parseFloat($('#productinorder-count').val());

        if (!isNaN(width) && !isNaN(height) && !isNaN(quantity)) {
            var oneSquare = (width) * (height) / 1000000;

            if(oneSquare <= 0.2){
                var actualPrice = pricePerPieceResponse;
            } else {
                var actualPrice = priceResponse;
            }

            square = (width) * (height) * (quantity) / 1000000;
            $('#square').val(square.toFixed(2));
            $('#price-id').val(actualPrice);
            if(oneSquare <= 0.2) {
                var curr_val = actualPrice * quantity;
                $('#sum-id').val(curr_val.toFixed(2));
            } else {
                var curr_val = oneSquare * actualPrice * quantity;
                $('#sum-id').val(curr_val.toFixed(2));
            }
        } else {
            $('#square').val(0);
        }

    });

    $(document).on('click', '.reset', function (event) {
        let modal = $(this).closest('.modal');
        modal.modal('toggle');
    });

    // $(document).on('click', '#report-act-button', function (event) {
    //     event.preventDefault();
    //     let form = $(this).closest('form');
    //     $.ajax({
    //         url: '/admin/report/order',
    //         method: 'post',
    //         data: form.serialize(),
    //         success: function (data) {
    //             data = JSON.parse(data)
    //             urlDownload = data.filePath;
    //             fileName = data.fileName;

    //         }
    //     });


    // });

    // $(document).on('click', '#report-delivery-button', function (event) {
    //     event.preventDefault();
    //     let form = $(this).closest('form');
    //     console.log(form.serialize())
    //     $.ajax({
    //         url: '/admin/report/delivery',
    //         method: 'post',
    //         data: form.serialize(),
    //         success: function (data) {

    //         }
    //     });


    // });
    /*
    $(document).on('submit', '#add-product-form', function (event) {
        event.preventDefault();

        $.pjax.reload({ container: '#add-to-order' });

        $('#modal-add-product').modal('hide');

        $.ajax({
            url: 'add-to-order',
            type: 'POST',
            data: $(this).serialize(),
            success: function (response) {
                alert('Товар успешно добавлен!!!');

                getSummaryAjax();
                $.pjax.reload({ container: '#order-products' });
            },
            error: function (xhr, status, error) {
                // Обработка ошибки
                console.log(xhr.responseText);
            }
        });

    });
     */
    autoGenerateNamePriceList();
    $('.multiple-input-list select').on('change', function (e) {
        autoGenerateNamePriceList();
    });

    $(".js-input-plus").click(function () {
        autoGenerateNamePriceList();
    });
    $("#formSubmit").click(function () {
        $('#client_form').submit();
    });

    $(".js-input-remove").click(function () {
        autoGenerateNamePriceList();
    });

    autoGenerateNamePriceList();

});

const autoGenerateNamePriceList = () => {
    let namePriceList = '';
    $('#pricelist-title').val();
    $('.list-cell__glass_ids select').each((key, select) => {
        const glass = $(select).find('option:selected').text();
        const frame = $(`#pricelist-frame_ids-${key} option:selected`).text();

        if (glass) {
            namePriceList += glass;

            if (frame !== '') {
                namePriceList += `-${frame}-`;
            }
        }
    });

    $('#pricelist-title').val(namePriceList);

};

function getSummaryAjax() {
    let id = $('#oirder-id').val();
    $.ajax({
        url: 'get-summary',
        method: 'get',
        data: {
            id: id
        },
        success: function (response) {
            $('#summary-id').val(response);
        },
        error: function (xhr, status, error) {
            // Обработка ошибки
            console.log(xhr.responseText);
        }
    });
}

function addGetParameters(getParameters, href){
    if(getParameters === undefined || !getParameters || typeof(getParameters) != 'object'){
        if(!href) {
            return '' + location.href.toString();
        } else {
            return '' + href;
        }
    }
    if(!href) {
        var questSplit = ('' + location.href.toString()).split('?');
    } else {
        var questSplit = ('' + href).split('?');
    }
    var url = questSplit[0];
    if(questSplit.length > 1){
        var uri = questSplit[1];
        var paramsStrings = uri.split('&');
        var found;
        for(var paramName in getParameters){
            found = false;
            for(var index = 0; index < paramsStrings.length; index++){
                if(paramsStrings[index].indexOf(paramName + '=') === 0){
                    paramsStrings.splice(index, 1, paramName + '=' + getParameters[paramName]);
                    found = true;
                }
            }
            if(!found){
                paramsStrings[paramsStrings.length] = paramName + '=' + getParameters[paramName];
            }
        }
    } else {
        var paramsStrings = [];
        for(var paramName in getParameters){
            paramsStrings[paramsStrings.length] = paramName + '=' + getParameters[paramName];
        }
    }
    return url + '?' + paramsStrings.join('&');
}

//Получает GET-параметр из строки браузера.
function getGetParameter(getParameter, defaultValue){
    if(!defaultValue && defaultValue !== 0 && defaultValue !== '0'){
        defaultValue = null;
    }
    var questSplit = ('' + location.href.toString()).split('?');
    if(questSplit.length > 1){
        var uri = questSplit[1];
        var paramsStrings = uri.split('&');
        var res_str;
        var res_split;

        for(var index = 0; index < paramsStrings.length; index++){
            if(paramsStrings[index].indexOf(getParameter + '=') === 0){
                res_str = paramsStrings[index];
                res_split = res_str.split('=');
                if(res_split.length > 1){
                    return res_split[1];
                } else {
                    return defaultValue;
                }

            }
        }

        return defaultValue;


    } else {
        return defaultValue;
    }
}

//Удалить get-параметр
function removeGetParameter1(get_parameter, fromHref) {
    var get_parameter_index = fromHref.indexOf('?' + get_parameter);
    if (get_parameter_index == -1) {
        get_parameter_index = fromHref.indexOf('&' + get_parameter);
    } else {
        get_parameter_index++;
    }

    if (get_parameter_index == -1) {
        return fromHref;
    }

    var index = get_parameter_index;
    var start_index = get_parameter_index;

    do{
        if(index >= fromHref.length){
            break;
        }
        if((fromHref.charAt(index) == '&') && (index != start_index)){
            index--;
            break;
        }
        index++;
    } while(!((fromHref.charAt(index) == '&') && (index != start_index)));

    var end_index = index;

    var result_str = fromHref.replace(fromHref.slice(start_index, end_index),'');

    result_str = removeGetParameter1(get_parameter, result_str);

    if(result_str.charAt(result_str.length - 1) == '?'){
        result_str = result_str.substr(0, result_str.length - 1);
    }

    return result_str;
}
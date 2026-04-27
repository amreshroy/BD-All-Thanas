let bdData = null;

function loadData(cb){
    let cache = localStorage.getItem('bd_data');

    if(cache){
        bdData = JSON.parse(cache);
        cb();
        return;
    }

    fetch(bd_ajax.url)
    .then(r => r.json())
    .then(data => {
        bdData = data;
        localStorage.setItem('bd_data', JSON.stringify(data));
        cb();
    });
}

jQuery(function($){

    function loadThana(code, type, selected = ''){

        let field = type === 'shipping'
            ? $('select[name="shipping_thana"]')
            : $('select[name="billing_thana"]');

        if(!field.length) return; // important (field not loaded yet)

        field.empty();

        if(bdData[code]){
            field.append('<option value="">Select Thana</option>');

            bdData[code].thanas.forEach(t => {
                field.append('<option value="'+t+'">'+t+'</option>');
            });

            if(selected){
                field.val(selected);
            }
        }
    }

    loadData(function(){

        // Billing change
        $(document.body).on('change','select[name="billing_state"]', function(){
            loadThana($(this).val(), 'billing');
        });

        // Shipping change
        $(document.body).on('change','select[name="shipping_state"]', function(){
            loadThana($(this).val(), 'shipping');
        });

        /**
         * MAIN FIX: handle AJAX reload + checkbox toggle
         */
        function refreshFields(){

            let bCode = $('select[name="billing_state"]').val();
            let sCode = $('select[name="shipping_state"]').val();

            let bSel = $('select[name="billing_thana"]').val();
            let sSel = $('select[name="shipping_thana"]').val();

            if(bCode){
                loadThana(bCode, 'billing', bSel);
            }

            // Only load shipping if checkbox is active
            if($('#ship-to-different-address-checkbox').is(':checked')){
                if(sCode){
                    loadThana(sCode, 'shipping', sSel);
                }
            }
        }

        // Run after checkout update (shipping change, etc.)
        $(document.body).on('updated_checkout', function(){
            refreshFields();
        });

        // Run when checkbox toggled
        $('#ship-to-different-address-checkbox').change(function(){

            setTimeout(() => {
                refreshFields();
            }, 200);

        });

    });

});
<script>
    /* ==========================================================
       posme - conversion de moneda unica (C$ / US$)
       Usada por: facturacion (app_invoice_billing), abonos (app_box_share) y demas vistas con tipo de cambio.
       La tasa se guarda con dos convenciones segun la empresa:
         - US$ por C$ (ej. 0.0273)  - C$ por US$ (ej. 36.6243)
       Aqui siempre se trabaja con T = cordobas por dolar: T = (r >= 1 ? r : 1 / r).
       El formato visual nunca altera el valor: todo se calcula con numeros puros.
       Se puede incluir varias veces: solo define las funciones la primera vez.
       ========================================================== */
    if (typeof window.fnTasaCordobaPorDolar !== "function") {

        //Convierte texto con comas, vacio o invalido a numero puro (nunca NaN)
        window.fnMonedaNum = function (valor) {
            if (valor === null || valor === undefined) return 0;
            if (typeof valor === "number") return isNaN(valor) ? 0 : valor;
            var numero = parseFloat(String(valor).replace(/,/g, "").replace(/[^0-9.\-]/g, ""));
            return isNaN(numero) ? 0 : numero;
        };

        //Redondeo a 2 decimales
        window.fnMonedaRedondear = function (valor) {
            var numero = fnMonedaNum(valor);
            return Math.round((numero + (numero >= 0 ? Number.EPSILON : -Number.EPSILON)) * 100) / 100;
        };

        /**
         * Tasa en cordobas por dolar, sin importar la convencion con que la guardo la empresa.
         * @param {number|string} r Tasa tal como viene (0.0273 o 36.6243).
         * @return {number} T (C$ por US$); 0 si la tasa no es valida.
         */
        window.fnTasaCordobaPorDolar = function (r) {
            var tasa = fnMonedaNum(r);
            if (tasa <= 0) return 0;
            return tasa >= 1 ? tasa : 1 / tasa;
        };

        /**
         * Tasa en dolares por cordoba (1 / T), sin importar la convencion.
         * @param {number|string} r Tasa tal como viene.
         * @return {number} 1 / T; 0 si la tasa no es valida.
         */
        window.fnTasaDolarPorCordoba = function (r) {
            var tasa = fnTasaCordobaPorDolar(r);
            return tasa > 0 ? 1 / tasa : 0;
        };

        /**
         * Convierte un monto a la otra moneda.
         * @param {number|string} monto     Monto a convertir.
         * @param {boolean}       deCordoba true: C$ -> US$ (monto / T); false: US$ -> C$ (monto * T).
         * @param {number|string} [r]       Tasa (cualquier convencion); por defecto #txtExchangeRate.
         * @return {number} Monto convertido sin redondear (0 si no hay tasa valida).
         */
        window.fnConvertirMoneda = function (monto, deCordoba, r) {
            var origen = (r === undefined && window.jQuery) ? window.jQuery("#txtExchangeRate").val() : r;
            var tasa   = fnTasaCordobaPorDolar(origen);
            if (tasa <= 0) return 0;
            return deCordoba ? fnMonedaNum(monto) / tasa : fnMonedaNum(monto) * tasa;
        };

        /**
         * Total recibido expresado en la moneda del documento.
         *   Documento C$:  recibido = C$ + US$ x T
         *   Documento US$: recibido = US$ + C$ / T
         * @param {boolean} documentoEnCordoba true si el documento es en C$ (moneda nacional).
         * @param {Array}   montosCordoba      Montos recibidos en C$.
         * @param {Array}   montosDolar        Montos recibidos en US$.
         * @param {number|string} [r]          Tasa (cualquier convencion); por defecto #txtExchangeRate.
         * @return {number} Recibido redondeado a 2 decimales.
         */
        window.fnTotalRecibidoFactura = function (documentoEnCordoba, montosCordoba, montosDolar, r) {
            var sumaCordoba = 0;
            var sumaDolar   = 0;
            (montosCordoba || []).forEach(function (m) { sumaCordoba = sumaCordoba + fnMonedaNum(m); });
            (montosDolar   || []).forEach(function (m) { sumaDolar   = sumaDolar   + fnMonedaNum(m); });

            //Se convierte la suma (una sola vez) para no acumular redondeos
            var recibido = documentoEnCordoba
                ? sumaCordoba + fnConvertirMoneda(sumaDolar, false, r)
                : sumaDolar + fnConvertirMoneda(sumaCordoba, true, r);
            return fnMonedaRedondear(recibido);
        };
    }
</script>

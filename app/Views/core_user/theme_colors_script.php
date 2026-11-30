<!-- Tema / Colores del usuario: vista previa en vivo y armado del JSON (txtThemeColors) -->
<script>
    $(document).ready(function(){
        var themeLlaves   = ["top", "side1", "side2", "accent", "text"];
        var themeRaiz     = document.documentElement;

        // Lee los 5 selectores de color y arma el objeto del tema
        function fnThemeLeerSelectores(){
            var colores = {};
            for (var i = 0; i < themeLlaves.length; i++){
                colores[themeLlaves[i]] = $("#txtThemeColor_" + themeLlaves[i]).val().toLowerCase();
            }
            return colores;
        }

        // Vista previa: cambia las variables CSS en <html> y activa la clase del tema
        function fnThemeAplicar(colores){
            for (var i = 0; i < themeLlaves.length; i++){
                themeRaiz.style.setProperty("--pmt-" + themeLlaves[i], colores[themeLlaves[i]]);
            }
            themeRaiz.classList.add("pm-tema-usuario");
            $("#txtThemeColors").val(JSON.stringify(colores));
            $("#lblThemeEstado").text("Tema personalizado (sin guardar)");
            fnThemeMarcarPreset(colores);
        }

        // Resalta el preset que coincide con los colores actuales
        function fnThemeMarcarPreset(colores){
            $(".pm-tema-preset").each(function(){
                var igual = true;
                for (var i = 0; i < themeLlaves.length; i++){
                    if (String($(this).data(themeLlaves[i])).toLowerCase() != colores[themeLlaves[i]]) igual = false;
                }
                $(this).toggleClass("active", igual);
            });
        }

        // Elegir una combinacion lista
        $(document).on("click", ".pm-tema-preset", function(e){
            e.preventDefault();
            var colores = {};
            for (var i = 0; i < themeLlaves.length; i++){
                colores[themeLlaves[i]] = String($(this).data(themeLlaves[i])).toLowerCase();
                $("#txtThemeColor_" + themeLlaves[i]).val(colores[themeLlaves[i]]);
            }
            fnThemeAplicar(colores);
        });

        // Cambiar un color individual
        $(document).on("input change", ".pm-tema-color", function(){
            fnThemeAplicar(fnThemeLeerSelectores());
        });

        // Restablecer: quita el tema (se guarda NULL) y vuelve a los colores originales
        $(document).on("click", "#btnThemeReset", function(e){
            e.preventDefault();
            var original = $(".pm-tema-preset").last();
            for (var i = 0; i < themeLlaves.length; i++){
                themeRaiz.style.removeProperty("--pmt-" + themeLlaves[i]);
                $("#txtThemeColor_" + themeLlaves[i]).val(String(original.data(themeLlaves[i])));
            }
            themeRaiz.classList.remove("pm-tema-usuario");
            $("#txtThemeColors").val("");
            $("#lblThemeEstado").text("Tema original (sin guardar)");
            $(".pm-tema-preset").removeClass("active");
        });

        // Al cargar solo se marca el preset del tema guardado (no se aplica vista previa)
        if ($("#txtThemeColors").val() != ""){
            fnThemeMarcarPreset(fnThemeLeerSelectores());
        }
    });
</script>

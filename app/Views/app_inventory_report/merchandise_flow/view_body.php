<?php helper_getHtmlOfReportFilterOpen("Flujo de mercancia", "🔄", "Inventario"); ?>

    <div class="prf-field">
        <label class="pv2-label" for="txtWarehouseID">Bodega</label>
        <select name="txtWarehouseID" id="txtWarehouseID" class="form-control">
                <option value="0">TODAS</option>
                <?php
                if($objListWarehouse)
                foreach($objListWarehouse as $i){
                    echo "<option value='".$i->warehouseID."'>".$i->name."</option>";
                }
                ?>
        </select>
    </div>

    <div class="prf-field">
        <label class="pv2-label" for="txtStartOn">Fecha inicial</label>
        <input class="form-control" type="text" name="txtStartOn" id="txtStartOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
    </div>

    <div class="prf-field">
        <label class="pv2-label" for="txtEndOn">Fecha final</label>
        <input class="form-control" type="text" name="txtEndOn" id="txtEndOn" value="<?php echo substr(helper_getDate(),0,10); ?>" autocomplete="off">
    </div>

    <div class="prf-field">
        <label class="pv2-label" for="txtHoraInicial_hora">Hora inicial</label>
        <?php
        echo helper_GetHtmlControlHora("txtHoraInicial",helper_getDate());
        ?>
    </div>

    <div class="prf-field">
        <label class="pv2-label" for="txtHoraFinal_hora">Hora final</label>
        <?php
        echo helper_GetHtmlControlHora("txtHoraFinal",helper_getDateTime());
        ?>
    </div>

    <!-- Sin seleccion = se incluyen todas las transacciones de entrada / salida -->
    <div class="prf-field is-wide">
        <label class="pv2-label" for="txtTransactionIDInput">Transacciones de entrada (ninguna = todas)</label>
        <select name="txtTransactionIDInput" id="txtTransactionIDInput" class="form-control" multiple size="6">
                <?php
                if($objListTransactionInput)
                foreach($objListTransactionInput as $i){
                    echo "<option value='".$i->transactionID."'>".htmlspecialchars($i->name, ENT_QUOTES, 'UTF-8')."</option>";
                }
                ?>
        </select>
    </div>

    <div class="prf-field is-wide">
        <label class="pv2-label" for="txtTransactionIDOutput">Transacciones de salida (ninguna = todas)</label>
        <select name="txtTransactionIDOutput" id="txtTransactionIDOutput" class="form-control" multiple size="6">
                <?php
                if($objListTransactionOutput)
                foreach($objListTransactionOutput as $i){
                    echo "<option value='".$i->transactionID."'>".htmlspecialchars($i->name, ENT_QUOTES, 'UTF-8')."</option>";
                }
                ?>
        </select>
    </div>

<?php helper_getHtmlOfReportFilterClose(); ?>

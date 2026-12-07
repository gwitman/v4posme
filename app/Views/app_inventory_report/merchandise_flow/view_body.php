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

    <?php
    /**
     * Imprime un panel de transacciones seleccionables (chips con casilla),
     * con buscador, botones Todas/Limpiar y contador de seleccionadas.
     * Sin seleccion = se incluyen todas las transacciones del grupo.
     *
     * @param string $id     Identificador del panel (txtTransactionIDInput / txtTransactionIDOutput).
     * @param string $titulo Titulo visible del panel.
     * @param string $tipo   "in" (entrada) u "out" (salida), define el color.
     * @param array  $lista  Transacciones (transactionID, name).
     * @return void
     */
    $fnPanelTransaction = function($id, $titulo, $tipo, $lista){
        ?>
        <div class="prf-field is-wide">
            <div class="mf-panel mf-<?php echo $tipo; ?>" id="<?php echo $id; ?>">
                <div class="mf-panel-head">
                    <span class="mf-panel-title"><span class="mf-dot"></span><?php echo $titulo; ?></span>
                    <span class="mf-count">Todas</span>
                </div>
                <div class="mf-tools">
                    <input type="search" class="form-control mf-search" placeholder="Buscar transacción..." autocomplete="off">
                    <button type="button" class="mf-btn mf-all">Todas</button>
                    <button type="button" class="mf-btn mf-clear">Limpiar</button>
                </div>
                <div class="mf-chips">
                    <?php
                    if($lista)
                    foreach($lista as $i){
                        $nombre = htmlspecialchars($i->name, ENT_QUOTES, 'UTF-8');
                        echo "<label class='mf-chip' data-name='".$nombre."'>".
                             "<input type='checkbox' value='".(int)$i->transactionID."'>".
                             "<span class='mf-check'></span><span class='mf-text'>".$nombre."</span></label>";
                    }
                    ?>
                    <p class="mf-empty" hidden>Sin coincidencias</p>
                </div>
                <p class="mf-hint">Si no marca ninguna se incluyen todas.</p>
            </div>
        </div>
        <?php
    };
    $fnPanelTransaction("txtTransactionIDInput",  "Transacciones de entrada", "in",  $objListTransactionInput);
    $fnPanelTransaction("txtTransactionIDOutput", "Transacciones de salida",  "out", $objListTransactionOutput);
    ?>

    <style>
        /* ===== Paneles de transacciones del flujo de mercancia (prefijo .mf) ===== */
        .mf-panel { --mf-c: var(--pv2-accent, #3949AB); --mf-bg: var(--pv2-accent-bg, #E8EAF6);
                    border: 1px solid var(--pv2-border, #E4E7EC); border-radius: 12px; background: #FFFFFF;
                    padding: 12px 14px; box-shadow: 0 1px 3px rgba(16,24,40,.05); }
        .mf-panel.mf-in  { --mf-c: #2E7D32; --mf-bg: #E8F5E9; }
        .mf-panel.mf-out { --mf-c: #C62828; --mf-bg: #FDECEA; }
        .mf-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
        .mf-panel-title { display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 14px; color: #344054; }
        .mf-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--mf-c); }
        .mf-count { font-size: 12px; font-weight: 700; color: var(--mf-c); background: var(--mf-bg);
                    border-radius: 20px; padding: 4px 12px; white-space: nowrap; }
        .mf-tools { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
        .mf-tools .mf-search { flex: 1 1 200px; min-width: 0; height: 38px; border-radius: 8px; }
        .mf-btn { min-height: 38px; padding: 0 14px; border-radius: 8px; border: 1px solid var(--pv2-border, #D0D5DD);
                  background: #FFFFFF; color: #344054; font-size: 13px; font-weight: 600; cursor: pointer;
                  transition: background .15s ease, color .15s ease, border-color .15s ease; }
        .mf-btn:hover { border-color: var(--mf-c); color: var(--mf-c); background: var(--mf-bg); }
        .mf-chips { display: flex; flex-wrap: wrap; gap: 8px; max-height: 210px; overflow-y: auto; padding: 2px; }
        .mf-chip { position: relative; display: inline-flex; align-items: center; gap: 8px; margin: 0; padding: 8px 12px;
                   border: 1px solid var(--pv2-border, #D0D5DD); border-radius: 20px; background: #F9FAFB;
                   font-size: 13px; font-weight: 500; color: #475467; cursor: pointer; user-select: none;
                   max-width: 100%; transition: all .15s ease; }
        .mf-chip[hidden] { display: none; }
        .mf-chip:hover { border-color: var(--mf-c); background: #FFFFFF; }
        .mf-chip input { position: absolute; opacity: 0; pointer-events: none; }
        /* Respaldo: si uniform llegara a envolver la casilla, se oculta su dibujo */
        .mf-chip .checker, .mf-chip .checker span { position: absolute; width: 0; height: 0; overflow: hidden; opacity: 0; background: none; }
        .mf-check { width: 16px; height: 16px; flex: 0 0 16px; border-radius: 4px; border: 2px solid #98A2B3;
                    background: #FFFFFF; position: relative; transition: all .15s ease; }
        .mf-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .mf-chip.is-on { border-color: var(--mf-c); background: var(--mf-bg); color: var(--mf-c); font-weight: 600; }
        .mf-chip.is-on .mf-check { border-color: var(--mf-c); background: var(--mf-c); }
        .mf-chip.is-on .mf-check::after { content: ""; position: absolute; left: 3px; top: 0; width: 5px; height: 9px;
                    border: solid #FFFFFF; border-width: 0 2px 2px 0; transform: rotate(45deg); }
        .mf-chip:focus-within { outline: 3px solid rgba(57,73,171,.25); outline-offset: 1px; }
        .mf-empty { margin: 4px; font-size: 13px; color: #98A2B3; }
        .mf-hint { margin: 8px 0 0; font-size: 12px; color: #98A2B3; }
        @media (max-width: 576px) {
            .mf-chip { flex: 1 1 100%; border-radius: 10px; padding: 10px 12px; }
            .mf-btn { flex: 1 1 0; }
        }
    </style>

<?php helper_getHtmlOfReportFilterClose(); ?>

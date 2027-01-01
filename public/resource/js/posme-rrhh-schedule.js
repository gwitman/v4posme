/* ==========================================================
   posMe - Horarios RRHH por tramos (sin Vue ni DOM)
   Expone window.PosmeHorario y module.exports (pruebas con Jest).

   Formato "days": {"1": [{start: 'HH:MM', end: 'HH:MM', lunch: 0}], ... "7": []}
   1 = lunes .. 7 = domingo es el dia en que INICIA el turno.

   validarSemana aplica EXACTAMENTE las reglas de
   core_web_rrhh_horario::normalizarTramos (servidor) y devuelve
   los mismos mensajes, para que la pantalla avise antes de guardar.
   ========================================================== */
(function (raiz, fabrica) {
    'use strict';
    var api = fabrica();
    if (typeof module === 'object' && module && module.exports) {
        module.exports = api;
    }
    if (typeof window !== 'undefined') {
        window.PosmeHorario = api;
    }
}(this, function () {
    'use strict';

    var MINUTOS_DIA       = 1440;
    var MINUTOS_SEMANA    = 10080;
    var MAX_TRAMOS_DIA    = 4;
    var MAX_MINUTOS_TRAMO = 960;

    /* Nombres iguales a los del servidor (mensajes de validacion) */
    var NOMBRES_DIA  = { 1: 'Lunes', 2: 'Martes', 3: 'Miercoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sabado', 7: 'Domingo' };
    /* Nombres para mostrar en pantalla */
    var DIAS = [
        { n: 1, corto: 'Lun', largo: 'Lunes' },
        { n: 2, corto: 'Mar', largo: 'Martes' },
        { n: 3, corto: 'Mié', largo: 'Miércoles' },
        { n: 4, corto: 'Jue', largo: 'Jueves' },
        { n: 5, corto: 'Vie', largo: 'Viernes' },
        { n: 6, corto: 'Sáb', largo: 'Sábado' },
        { n: 7, corto: 'Dom', largo: 'Domingo' }
    ];
    var LUN_VIE = [1, 2, 3, 4, 5];

    /* Plantillas rapidas del editor */
    var PLANTILLAS = [
        { id: 'corrida',  nombre: 'Corrida',  detalle: '08:00 am a 05:00 pm, almuerzo 60 min', tramos: [{ start: '08:00', end: '17:00', lunch: 60 }] },
        { id: 'quebrado', nombre: 'Quebrado', detalle: '08:00 am a 12:00 pm y 02:00 pm a 06:00 pm', tramos: [{ start: '08:00', end: '12:00', lunch: 0 }, { start: '14:00', end: '18:00', lunch: 0 }] },
        { id: 'nocturno', nombre: 'Nocturno', detalle: '09:00 pm a 03:00 am (+1)', tramos: [{ start: '21:00', end: '03:00', lunch: 0 }] },
        { id: 'medio',    nombre: 'Medio día', detalle: '08:00 am a 12:00 pm', tramos: [{ start: '08:00', end: '12:00', lunch: 0 }] }
    ];

    /**
     * Nombre del dia como lo escribe el servidor en sus mensajes.
     * @param {number} d 1 (lunes) .. 7 (domingo).
     * @return {string}
     */
    function nombreDia(d) {
        return NOMBRES_DIA[d] || ('Dia ' + d);
    }

    /**
     * Minutos desde la medianoche de 'HH:MM' o 'HH:MM:SS' (mismo patron que el servidor).
     * @param {string} hhmm
     * @return {number|null} null si no es valida.
     */
    function minutos(hhmm) {
        var m = /^(\d{1,2}):(\d{2})(:\d{2})?$/.exec(String(hhmm === null || hhmm === undefined ? '' : hhmm).trim());
        if (!m) { return null; }
        var h = parseInt(m[1], 10);
        var i = parseInt(m[2], 10);
        if (h > 23 || i > 59) { return null; }
        return h * 60 + i;
    }

    /**
     * Minutos absolutos (pueden pasar de 1440) a 'HH:MM'.
     * @param {number} min
     * @return {string}
     */
    function horaTexto(min) {
        var t = ((Math.round(min) % MINUTOS_DIA) + MINUTOS_DIA) % MINUTOS_DIA;
        var h = Math.floor(t / 60);
        var i = t % 60;
        return (h < 10 ? '0' : '') + h + ':' + (i < 10 ? '0' : '') + i;
    }

    /**
     * Minutos absolutos (pueden pasar de 1440) a texto de 12 horas: '09:30 am', '12:00 pm'. Solo para mostrar;
     * el valor que se guarda y se envia sigue siendo 'HH:MM' de 24 horas.
     * @param {number} min
     * @return {string}
     */
    function hora12Texto(min) {
        var p = horaTexto(min).split(':');
        var h = parseInt(p[0], 10);
        var h12 = h % 12 === 0 ? 12 : h % 12;
        return (h12 < 10 ? '0' : '') + h12 + ':' + p[1] + (h < 12 ? ' am' : ' pm');
    }

    /**
     * Hora digitada a 'HH:MM' de 24 horas. Acepta '9:30', '930', '9', '09:30 pm' y tambien '21:30'.
     * @param {string} texto
     * @param {string} periodo 'am' | 'pm': se usa si el texto no lo trae (13 a 23 siempre es pm; 00 es am).
     * @return {string|null} null si no es una hora completa y valida.
     */
    function hora24DeTexto(texto, periodo) {
        var limpio = String(texto === null || texto === undefined ? '' : texto).trim().toLowerCase().replace(/([ap])\s*\.?\s*m?\s*\.?$/, '$1');
        var m = /^(\d{1,2})(?:[:.\s]?(\d{2}))?\s*([ap])?$/.exec(limpio);
        //Un '0' solo es una hora a medio escribir (ej. 08:00)
        if (!m || limpio === '0') { return null; }
        var h = parseInt(m[1], 10);
        var i = m[2] === undefined ? 0 : parseInt(m[2], 10);
        if (h > 23 || i > 59) { return null; }
        if (h >= 1 && h <= 12) {
            h = (h % 12) + ((m[3] ? m[3] + 'm' : periodo) === 'pm' ? 12 : 0);
        }
        return horaTexto(h * 60 + i);
    }

    /**
     * Duracion de un tramo; si la salida es menor o igual que la entrada termina al dia siguiente.
     * @param {string} start 'HH:MM'
     * @param {string} end   'HH:MM'
     * @return {number} Minutos (0 = horas invalidas o iguales).
     */
    function duracion(start, end) {
        var s = minutos(start);
        var e = minutos(end);
        if (s === null || e === null) { return 0; }
        return (e - s + MINUTOS_DIA) % MINUTOS_DIA;
    }

    function esVacio(valor) {
        return String(valor === null || valor === undefined ? '' : valor).trim() === '';
    }

    /* Tramo con entrada y salida vacias: el servidor lo ignora */
    function tramoVacio(t) {
        return !t || (esVacio(t.start) && esVacio(t.end));
    }

    /* Almuerzo valido como en el servidor: vacio = 0; entero de 0 a 240 */
    function almuerzoValido(valor) {
        if (valor === undefined || valor === null || valor === '') { return true; }
        if (typeof valor === 'boolean') { return false; }
        var texto = String(valor).trim();
        if (!/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?$/.test(texto)) { return false; }
        var n = parseFloat(texto);
        return Math.floor(n) === n && n >= 0 && n <= 240;
    }

    function almuerzoNumero(valor) {
        if (valor === undefined || valor === null || valor === '') { return 0; }
        var n = parseFloat(String(valor).trim());
        return isNaN(n) ? 0 : Math.trunc(n);
    }

    function lista(valor) {
        return Array.isArray(valor) ? valor : [];
    }

    /**
     * Tramos del dia d de una semana (claves numericas o texto).
     * @param {Object} days
     * @param {number} d
     * @return {Array}
     */
    function tramosDe(days, d) {
        if (!days || typeof days !== 'object') { return []; }
        return lista(days[d] !== undefined ? days[d] : days[String(d)]);
    }

    /**
     * Posiciones absolutas de los tramos de un dia (minutos desde la medianoche del dia en que inicia).
     * Si un tramo empieza antes del fin del anterior se toma del dia siguiente (startNextDay);
     * si termina en o despues de la medianoche, endNextDay. Los tramos vacios o con horas invalidas
     * se devuelven con valido = false y no cuentan para los siguientes.
     *
     * @param {Array} tramos [{start, end, lunch}]
     * @return {Array} [{pos, start, end, valido, startAbs, endAbs, startNextDay, endNextDay, minutes, movido}]
     */
    function normalizarDia(tramos) {
        var result  = [];
        var prevEnd = null;
        lista(tramos).forEach(function (t, pos) {
            var item = { pos: pos, start: t ? t.start : '', end: t ? t.end : '', valido: false, startAbs: 0, endAbs: 0, startNextDay: 0, endNextDay: 0, minutes: 0, movido: false };
            if (tramoVacio(t)) { result.push(item); return; }
            var s = minutos(t.start);
            var e = minutos(t.end);
            if (s === null || e === null || s === e) { result.push(item); return; }
            var dur      = (e - s + MINUTOS_DIA) % MINUTOS_DIA;
            var startAbs = s;
            if (prevEnd !== null) {
                startAbs = s + Math.floor(prevEnd / MINUTOS_DIA) * MINUTOS_DIA;
                if (startAbs < prevEnd) {
                    startAbs   += MINUTOS_DIA;
                    item.movido = true;
                }
            }
            item.valido       = true;
            item.startAbs     = startAbs;
            item.endAbs       = startAbs + dur;
            item.startNextDay = startAbs >= MINUTOS_DIA ? 1 : 0;
            item.endNextDay   = item.endAbs >= MINUTOS_DIA ? 1 : 0;
            item.minutes      = dur;
            prevEnd           = item.endAbs;
            result.push(item);
        });
        return result;
    }

    /**
     * Valida la semana con las reglas del servidor (core_web_rrhh_horario::normalizarTramos).
     * Por cada dia se reporta el primer error (como el servidor, que se detiene en el primero);
     * mensaje es el primero que devolveria el servidor.
     *
     * @param {Object} days {"1": [{start, end, lunch}], ... "7": []} tal como se enviara (ver prepararSemana).
     * @return {Object} ok, mensaje ('' si ok), errores [{dia, tramo, pos, campo, mensaje}], porDia {d: error|null}
     */
    function validarSemana(days) {
        var errores = [];
        var porDia  = {};
        var limites = {};
        var algunDia = false;

        for (var d = 1; d <= 7; d++) {
            porDia[d] = null;
            var error = validarDia(d, tramosDe(days, d));
            if (error) {
                porDia[d] = error;
                errores.push(error);
                algunDia  = true;
                continue;
            }
            var norm = normalizarDia(tramosDe(days, d)).filter(function (x) { return x.valido; });
            if (norm.length > 0) {
                algunDia   = true;
                limites[d] = { firstStart: norm[0].startAbs, lastEnd: norm[norm.length - 1].endAbs };
            }
        }

        if (!algunDia) {
            var vacio = { dia: 0, tramo: 0, pos: -1, campo: '', mensaje: 'Indique los tramos de al menos un dia.' };
            errores.push(vacio);
        } else if (errores.length === 0) {
            /* El turno de un dia no puede invadir el del dia siguiente (domingo contra el lunes siguiente) */
            for (var x = 1; x <= 7; x++) {
                var sig = x === 7 ? 1 : x + 1;
                if (!limites[x] || !limites[sig]) { continue; }
                var finSemana    = (x - 1) * MINUTOS_DIA + limites[x].lastEnd;
                var inicioSemana = (sig - 1) * MINUTOS_DIA + limites[sig].firstStart + (x === 7 ? MINUTOS_SEMANA : 0);
                if (finSemana > inicioSemana) {
                    var cruce = { dia: x, tramo: 0, pos: -1, campo: '', mensaje: nombreDia(x) + ': el ultimo tramo termina despues de que inicia el primer tramo del ' + nombreDia(sig) + '.' };
                    porDia[x] = cruce;
                    errores.push(cruce);
                    break;
                }
            }
        }

        return {
            ok:      errores.length === 0,
            mensaje: errores.length > 0 ? errores[0].mensaje : '',
            errores: errores,
            porDia:  porDia
        };
    }

    /**
     * Primer error de un dia (mismo orden de reglas que el servidor) o null.
     * @param {number} d
     * @param {Array}  tramos
     * @return {Object|null} {dia, tramo, pos, campo, mensaje}
     */
    function validarDia(d, tramos) {
        var dia       = nombreDia(d);
        var llenos    = [];
        var i;
        function err(n, pos, campo, mensaje) {
            return { dia: d, tramo: n, pos: pos, campo: campo, mensaje: mensaje };
        }

        /* Primero el almuerzo de cada tramo no vacio (el servidor lo revisa al leerlos) */
        for (i = 0; i < tramos.length; i++) {
            var t = tramos[i];
            if (tramoVacio(t)) { continue; }
            if (!almuerzoValido(t.lunch)) {
                return err(llenos.length + 1, i, 'lunch', dia + ', tramo ' + (llenos.length + 1) + ': el almuerzo debe ser un numero entero de 0 a 240 minutos.');
            }
            llenos.push({ pos: i, start: String(t.start === null || t.start === undefined ? '' : t.start).trim(), end: String(t.end === null || t.end === undefined ? '' : t.end).trim(), lunch: almuerzoNumero(t.lunch) });
        }
        if (llenos.length === 0) { return null; }
        if (llenos.length > MAX_TRAMOS_DIA) {
            return err(0, -1, '', dia + ': se permiten como maximo ' + MAX_TRAMOS_DIA + ' tramos por dia.');
        }

        var unTramo    = llenos.length === 1;
        var prevEnd    = null;
        var firstStart = 0;
        for (i = 0; i < llenos.length; i++) {
            var n = i + 1;
            var tr = llenos[i];
            var s = minutos(tr.start);
            var e = minutos(tr.end);
            if (s === null) { return err(n, tr.pos, 'start', dia + ', tramo ' + n + ': la hora de entrada debe tener el formato HH:MM.'); }
            if (e === null) { return err(n, tr.pos, 'end', dia + ', tramo ' + n + ': la hora de salida debe tener el formato HH:MM.'); }
            if (s === e)    { return err(n, tr.pos, 'end', dia + ', tramo ' + n + ': la hora de entrada y la de salida no pueden ser iguales.'); }

            var dur = (e - s + MINUTOS_DIA) % MINUTOS_DIA;
            if (dur > MAX_MINUTOS_TRAMO) {
                return err(n, tr.pos, 'end', dia + ', tramo ' + n + ': un tramo no puede durar mas de ' + (MAX_MINUTOS_TRAMO / 60) + ' horas.');
            }

            var movido = false;
            var startAbs;
            if (prevEnd === null) {
                startAbs   = s;
                firstStart = s;
            } else {
                startAbs = s + Math.floor(prevEnd / MINUTOS_DIA) * MINUTOS_DIA;
                if (startAbs < prevEnd) {
                    startAbs += MINUTOS_DIA;
                    movido    = true;
                }
            }
            var endAbs = startAbs + dur;
            if (endAbs - firstStart > MINUTOS_DIA) {
                if (movido) {
                    return err(n, tr.pos, 'start', dia + ': los tramos ' + (n - 1) + ' y ' + n + ' se cruzan.');
                }
                return err(n, tr.pos, 'end', dia + ': del inicio del primer tramo al fin del ultimo no puede pasar de 24 horas.');
            }

            /* Almuerzo: solo con un tramo en el dia */
            var lunchTramo = unTramo ? tr.lunch : 0;
            if (lunchTramo > 0 && lunchTramo >= dur) {
                return err(n, tr.pos, 'lunch', dia + ': el almuerzo (' + lunchTramo + ' min) debe ser menor que la duracion del tramo (' + dur + ' min).');
            }
            prevEnd = endAbs;
        }
        return null;
    }

    /**
     * Minutos esperados de un dia. Un tramo: duracion - almuerzo; varios: suma de los tramos.
     * Los tramos vacios o invalidos no cuentan. Nunca negativo.
     * @param {Array} tramos
     * @return {number}
     */
    function totalDia(tramos) {
        var validos = normalizarDia(tramos).filter(function (x) { return x.valido; });
        if (validos.length === 0) { return 0; }
        var suma = 0;
        validos.forEach(function (x) { suma += x.minutes; });
        if (validos.length === 1) {
            var t     = lista(tramos)[validos[0].pos] || {};
            var lunch = almuerzoValido(t.lunch) ? almuerzoNumero(t.lunch) : 0;
            return Math.max(0, suma - lunch);
        }
        return suma;
    }

    /**
     * Minutos esperados de la semana.
     * @param {Object} days
     * @return {number}
     */
    function totalSemana(days) {
        var total = 0;
        for (var d = 1; d <= 7; d++) {
            total += totalDia(tramosDe(days, d));
        }
        return total;
    }

    /**
     * Semana vacia {"1": [], ... "7": []}.
     * @return {Object}
     */
    function diasVacios() {
        var days = {};
        for (var d = 1; d <= 7; d++) { days[String(d)] = []; }
        return days;
    }

    /**
     * Semana del servidor (o de una plantilla) al modelo del editor: {start, end, lunch} como texto/numero.
     * @param {Object|null} days
     * @return {Object}
     */
    function desdeServidor(days) {
        var result = diasVacios();
        for (var d = 1; d <= 7; d++) {
            result[String(d)] = tramosDe(days, d).map(function (t) {
                return {
                    start: String((t && t.start) || '').substring(0, 5),
                    end:   String((t && t.end) || '').substring(0, 5),
                    lunch: t && t.lunch !== undefined && t.lunch !== null && t.lunch !== '' ? t.lunch : 0
                };
            });
        }
        return result;
    }

    /**
     * Semana tal como se valida y envia: el almuerzo solo vale si el dia tiene UNA fila;
     * con dos o mas filas se envia 0 (el hueco entre tramos es la pausa). Conserva las filas vacias.
     * @param {Object} days Modelo del editor.
     * @return {Object}
     */
    function prepararSemana(days) {
        var result = diasVacios();
        for (var d = 1; d <= 7; d++) {
            var tramos = tramosDe(days, d);
            //Las filas vacias (recien agregadas con "+ tramo") no cuentan: el almuerzo del tramo unico se conserva
            var unico  = tramos.filter(function (t) { return !tramoVacio(t); }).length <= 1;
            result[String(d)] = tramos.map(function (t) {
                var lunch = unico ? (t ? t.lunch : 0) : 0;
                if (typeof lunch === 'string' && /^\s*\d+\s*$/.test(lunch)) { lunch = parseInt(lunch, 10); }
                if (lunch === '' || lunch === null || lunch === undefined) { lunch = 0; }
                return { start: String((t && t.start) || '').trim(), end: String((t && t.end) || '').trim(), lunch: lunch };
            });
        }
        return result;
    }

    /**
     * Semana lista para el servidor: prepararSemana sin las filas vacias.
     * @param {Object} days Modelo del editor.
     * @return {Object} {"1": [{start, end, lunch}], ...}
     */
    function paraEnviar(days) {
        var p = prepararSemana(days);
        for (var d = 1; d <= 7; d++) {
            p[String(d)] = p[String(d)].filter(function (t) { return !tramoVacio(t); });
        }
        return p;
    }

    /**
     * Firma comparable de la semana (para detectar cambios sin guardar).
     * @param {Object} days
     * @return {string}
     */
    function firma(days) {
        var p = paraEnviar(days);
        var partes = [];
        for (var d = 1; d <= 7; d++) {
            partes.push(p[String(d)].map(function (t) { return t.start + '-' + t.end + '/' + String(t.lunch); }).join(','));
        }
        return partes.join('|');
    }

    /**
     * Copia de los tramos de una plantilla.
     * @param {string} id
     * @return {Array|null}
     */
    function tramosPlantilla(id) {
        for (var i = 0; i < PLANTILLAS.length; i++) {
            if (PLANTILLAS[i].id === id) {
                return PLANTILLAS[i].tramos.map(function (t) { return { start: t.start, end: t.end, lunch: t.lunch }; });
            }
        }
        return null;
    }

    /**
     * Texto de los tramos de un dia: '08:00 am - 12:00 pm, 02:00 pm - 06:00 pm' o '09:00 pm - 03:00 am (+1)' o '08:00 am - 05:00 pm (almuerzo 60 min)'.
     * @param {Array} tramos
     * @return {string} '' si no hay tramos.
     */
    function textoDia(tramos) {
        var norm   = normalizarDia(tramos).filter(function (x) { return x.valido; });
        var unico  = norm.length === 1;
        return norm.map(function (x) {
            var t     = lista(tramos)[x.pos] || {};
            var lunch = unico && almuerzoValido(t.lunch) ? almuerzoNumero(t.lunch) : 0;
            return hora12Texto(x.startAbs) + ' - ' + hora12Texto(x.endAbs) + (x.endNextDay ? ' (+1)' : '') + (lunch > 0 ? ' (almuerzo ' + lunch + ' min)' : '');
        }).join(', ');
    }

    /**
     * Resumen por dia de la semana para mostrar: solo los dias con tramos.
     * @param {Object} days
     * @return {Array} [{n, corto, texto, minutos}]
     */
    function resumenLineas(days) {
        var result = [];
        DIAS.forEach(function (d) {
            var tramos = tramosDe(days, d.n);
            var texto  = textoDia(tramos);
            if (texto !== '') {
                result.push({ n: d.n, corto: d.corto, texto: texto, minutos: totalDia(tramos) });
            }
        });
        return result;
    }

    return {
        MINUTOS_DIA:       MINUTOS_DIA,
        MINUTOS_SEMANA:    MINUTOS_SEMANA,
        MAX_TRAMOS_DIA:    MAX_TRAMOS_DIA,
        MAX_MINUTOS_TRAMO: MAX_MINUTOS_TRAMO,
        DIAS:              DIAS,
        LUN_VIE:           LUN_VIE,
        PLANTILLAS:        PLANTILLAS,
        nombreDia:         nombreDia,
        minutos:           minutos,
        horaTexto:         horaTexto,
        hora12Texto:       hora12Texto,
        hora24DeTexto:     hora24DeTexto,
        duracion:          duracion,
        normalizarDia:     normalizarDia,
        validarSemana:     validarSemana,
        totalDia:          totalDia,
        totalSemana:       totalSemana,
        diasVacios:        diasVacios,
        desdeServidor:     desdeServidor,
        prepararSemana:    prepararSemana,
        paraEnviar:        paraEnviar,
        firma:             firma,
        tramosPlantilla:   tramosPlantilla,
        textoDia:          textoDia,
        resumenLineas:     resumenLineas
    };
}));

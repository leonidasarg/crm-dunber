<?php
$titulo = 'Cargar consulta';
$cfg = config();
$inicial = id_get('cliente') ? fila('SELECT * FROM crm_clientes WHERE id = ?', [id_get('cliente')]) : null;
?>
<header class="page-head">
  <div class="stack g6">
    <a href="<?= h(url('/consultas')) ?>" class="eyebrow">← Consultas</a>
    <h1>Cargar consulta</h1>
  </div>
</header>
<?= form_accion('crear-consulta', ' class="stack g20" style="max-width: 860px"') ?>
  <section class="card pad-lg stack g16">
    <h2>Cliente</h2>
    <?= buscador_cliente($inicial) ?>
  </section>
  <section class="card pad-lg stack g16">
    <h2>Qué pidió</h2>
    <div class="grid-auto">
      <div class="field"><label for="origen">Llegó por</label><select id="origen" name="origen"><?= opciones_origen('whatsapp') ?></select></div>
      <?= campo_lista_otro('interes', 'interes', 'Le interesa', $cfg['intereses'], '', 'Ej.: energizantes') ?>
    </div>
    <div class="field"><label for="mensaje">Mensaje o notas</label><textarea id="mensaje" name="mensaje" rows="4" placeholder="Lo que preguntó, qué productos busca, cada cuánto compra..."></textarea></div>
    <div class="grid-auto">
      <div class="field"><label for="proxima_accion">Próxima acción</label><input id="proxima_accion" name="proxima_accion" placeholder="Responder la consulta"></div>
      <div class="field"><label for="proxima_fecha">Para cuándo</label><input id="proxima_fecha" name="proxima_fecha" type="date" value="<?= h(hoy()) ?>"></div>
    </div>
  </section>
  <div class="row g12"><button class="btn btn-primary">Guardar consulta</button><button name="y_pedido" value="1" class="btn">Guardar y cargar pedido</button><a href="<?= h(url('/consultas')) ?>" class="btn">Cancelar</a></div>
</form>

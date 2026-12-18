<?php $titulo = 'Nuevo cliente'; $cfg = config(); ?>
<header class="page-head">
  <div class="stack g6"><a href="<?= h(url('/clientes')) ?>" class="eyebrow">← Clientes</a><h1>Nuevo cliente</h1></div>
</header>
<?= form_accion('guardar-cliente', ' class="card pad-lg stack g20" style="max-width: 860px"') ?>
  <div class="grid-auto" style="--min: 300px; --gap: 28px">
    <div class="stack g12">
      <h3>Negocio y contacto</h3>
      <div class="field"><label for="n">Nombre del negocio</label><input id="n" name="nombre" required value="<?= h(get('nombre')) ?>"<?= get('nombre') ? '' : ' autofocus' ?> placeholder="Ej.: Kiosco El Sol"></div>
      <?= campo_lista_otro('tn', 'tipo_negocio', 'Tipo de negocio', $cfg['tipos_negocio'], '', 'Ej.: Club, Distribuidor') ?>
      <div class="field"><label for="c">Persona de contacto</label><input id="c" name="contacto"></div>
      <div class="field"><label for="t">Teléfono</label><input id="t" name="telefono" type="tel" value="<?= h(get('telefono')) ?>"></div>
      <div class="field"><label for="m">Mail</label><input id="m" name="mail" type="email"></div>
    </div>
    <div class="stack g12">
      <h3>Ubicación</h3>
      <div class="field"><label for="d">Dirección</label><input id="d" name="direccion" placeholder="Calle y número"></div>
      <div class="grid-auto" style="--min: 140px; --gap: 12px">
        <div class="field"><label for="l">Localidad</label><input id="l" name="localidad" list="localidades"></div>
        <div class="field"><label for="pr">Provincia</label><input id="pr" name="provincia" value="La Rioja"></div>
      </div>
      <div class="field"><label for="mu">Link de Google Maps (opcional)</label><input id="mu" name="mapa_url" type="url" placeholder="https://maps.app.goo.gl/..."></div>
    </div>
  </div>
  <datalist id="localidades"><?php foreach (['Chepes', 'Chamical', 'Villa Unión', 'Milagro'] as $l): ?><option value="<?= h($l) ?>"><?php endforeach ?></datalist>
  <div class="field"><label for="no">Notas</label><textarea id="no" name="notas" rows="3" placeholder="Horarios para recibir, qué marcas vende, cómo paga..."></textarea></div>
  <div class="row g12"><button class="btn btn-primary">Guardar cliente</button><a href="<?= h(url('/clientes')) ?>" class="btn">Cancelar</a></div>
</form>

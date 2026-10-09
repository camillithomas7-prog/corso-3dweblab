<?php
require_once __DIR__ . '/inc/layout.php';
$code = require_code();
$pk = db()->query('SELECT * FROM packages WHERE published=1 ORDER BY pos, id')->fetchAll();
$mail = setting('services_mail', 'supporto@3dweblab.it');

/** 1650 → "1.650" */
function eur(float $n): string {
    return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
}
/** Testo della richiesta, uguale per mail, Gmail e chat di supporto. */
function richiesta(array $p): array {
    $sub = 'Prenotazione pacchetto - ' . $p['title'];
    $body = "Salve,\n\nvorrei prenotare il pacchetto \"{$p['title']}\" ("
          . eur((float)$p['price']) . " €" . ($p['period'] ? ' ' . $p['period'] : '') . ").\n\n"
          . "Nome e cognome:\nTelefono:\nDue righe sul mio progetto:\n\nGrazie.";
    return [$sub, $body];
}
function mailto(string $to, array $p): string {
    [$sub, $body] = richiesta($p);
    return 'mailto:' . $to . '?subject=' . rawurlencode($sub) . '&body=' . rawurlencode(str_replace("\n", "\r\n", $body));
}
function gmail(string $to, array $p): string {
    [$sub, $body] = richiesta($p);
    return 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($to)
         . '&su=' . rawurlencode($sub) . '&body=' . rawurlencode($body);
}

head('Servizi'); topbar($code, '', 'servizi.php'); ?>
<div class="wrap" style="padding-top:26px;padding-bottom:90px">

  <div class="svhead">
    <div class="kicker" style="margin-bottom:9px">Riservato agli studenti</div>
    <h1>Pensiamoci insieme</h1>
    <p>Il corso ti dà il metodo. Se a un certo punto vuoi qualcuno accanto — o vuoi
       semplicemente che il sito lo costruiamo noi — questi sono i modi per lavorare
       con il nostro team, a condizioni che valgono solo per chi ha comprato il corso.</p>
  </div>

  <div class="pkgs">
    <?php foreach ($pk as $p):
      $sc = ((float)$p['price_was'] > 0)
          ? round((1 - (float)$p['price'] / (float)$p['price_was']) * 100) : 0; ?>
      <div class="pkg <?= $p['featured'] ? 'hot' : '' ?>">
        <?php if ($p['badge']): ?><span class="pbadge"><?= e($p['badge']) ?></span><?php endif; ?>
        <div class="ph">
          <div class="kicker"><?= e($p['kicker']) ?></div>
          <h2><?= e($p['title']) ?></h2>
          <p class="pintro"><?= e($p['intro']) ?></p>
        </div>

        <div class="pprice">
          <span class="now"><?= eur((float)$p['price']) ?> €</span>
          <?php if ((float)$p['price_was'] > 0): ?>
            <span class="was"><?= eur((float)$p['price_was']) ?> €</span>
          <?php endif; ?>
          <?php if ($p['period']): ?><span class="per"><?= e($p['period']) ?></span><?php endif; ?>
          <?php if ($sc > 0): ?><span class="off">−<?= $sc ?>%</span><?php endif; ?>
        </div>

        <?php if ($p['bullets']): ?>
        <ul class="pbul">
          <?php foreach (preg_split('/\r?\n/', trim($p['bullets'])) as $b): if (!trim($b)) continue; ?>
            <li>
              <svg width="15" height="15" viewBox="0 0 15 15" fill="none" stroke="currentColor"
                   stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l3 3 6-7"/></svg>
              <span><?= e(trim($b)) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <div class="pfoot">
          <?php if ($p['note']): ?><p class="pnote"><?= e($p['note']) ?></p><?php endif; ?>
          <?php [$sub, $body] = richiesta($p); ?>
          <button type="button" class="btn w" data-req="<?= (int)$p['id'] ?>">Richiedi questo pacchetto</button>
          <div class="reqbox" id="req<?= (int)$p['id'] ?>" hidden>
            <p>Come preferisci contattarci?</p>
            <a class="btn sm w" href="supporto.php?pkg=<?= (int)$p['id'] ?>">Scrivici dal Supporto</a>
            <a class="btn sm gh w" href="<?= e(gmail($mail, $p)) ?>" target="_blank" rel="noopener">Apri in Gmail</a>
            <a class="btn sm gh w" href="<?= e(mailto($mail, $p)) ?>">Usa la tua app di posta</a>
            <button type="button" class="btn sm gh w" data-copy="<?= e($sub . "\n\n" . $body) ?>">Copia il messaggio</button>
            <small>Se scrivi da un'altra casella, l'indirizzo è <b><?= e($mail) ?></b></small>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="howto">
    <h3>Come si prenota</h3>
    <div class="steps3">
      <div><span>1</span><b>Scrivici</b>
        <p>Premi il pulsante del pacchetto che ti interessa e scegli come contattarci:
           dalla sezione <a href="supporto.php">Supporto</a> qui nella piattaforma oppure via email.
           Il messaggio è già compilato: aggiungi il tuo <strong>recapito telefonico</strong> e invia.</p>
        <p class="mailrow"><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></p></div>
      <div><span>2</span><b>Ti chiamiamo</b>
        <p>Un nostro consulente ti contatta entro <strong>12/24 ore</strong> per capire cosa ti serve
           e confermare il pacchetto giusto per te.</p></div>
      <div><span>3</span><b>Si parte</b>
        <p>Al telefono definiamo tempi e modalità di pagamento, poi si comincia a lavorare
           sul tuo progetto.</p></div>
    </div>
    <p class="hnote">Prezzi in euro, IVA inclusa dove applicabile. Le condizioni indicate sono
       riservate agli studenti del corso e non sono cedibili.</p>
  </div>
</div>
<style>
.reqbox{margin-top:10px;display:grid;gap:8px;padding:14px;border:1px solid var(--line);border-radius:10px;background:#0a0c14}
.reqbox[hidden]{display:none}
.reqbox p{margin:0 0 2px;font-size:13px;font-weight:600;color:var(--ink2)}
.reqbox small{font-size:12px;color:var(--dim);line-height:1.5;overflow-wrap:anywhere}
.reqbox small b{color:var(--ink2)}
</style>
<script>
document.querySelectorAll('[data-req]').forEach(b=>b.addEventListener('click',()=>{
  const box=document.getElementById('req'+b.dataset.req); box.hidden=!box.hidden;
}));
document.querySelectorAll('[data-copy]').forEach(b=>b.addEventListener('click',()=>{
  const t=b.dataset.copy, fatto=()=>{ b.textContent='Copiato!'; setTimeout(()=>b.textContent='Copia il messaggio',2000); };
  if(navigator.clipboard) navigator.clipboard.writeText(t).then(fatto,()=>{});
  else { const a=document.createElement('textarea'); a.value=t; document.body.appendChild(a); a.select(); document.execCommand('copy'); a.remove(); fatto(); }
}));
</script>
<?php mbar('servizi.php'); foot();

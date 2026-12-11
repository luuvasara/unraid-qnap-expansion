<?php
/* The Status tab's checks against the kit's made-up TL-D1600S server and variations of it. Run: php tests/status-test.php <work dir> */
$W = $argv[1];
$P = __DIR__ . '/../src/usr/local/emhttp/plugins/qnap-expansion';
$fail = 0;
$is = function (string $what, $got, $want) use (&$fail) {
  if ($got === $want) echo "ok   $what\n"; else { echo "FAIL $what: got " . json_encode($got) . ', want ' . json_encode($want) . "\n"; $fail = 1; }
};
$mk = function (string $d, array $links = [], bool $gone = false) {
  exec('rm -rf ' . escapeshellarg($d)); mkdir($d, 0755, true);
  $f = function () use ($d, $links, $gone) { $ENCLOSURE_FIXTURE = $d; $ENCLOSURE_FIXTURE_LINKS = $links; require __DIR__ . '/../kit/render/enclosure-fixture.php'; require __DIR__ . '/../kit/render/enclosure-state-fixture.php';
    if ($gone) require __DIR__ . '/../kit/render/enclosure-gone-fixture.php'; };
  $f();
};
$detail = function ($s, $t) { foreach ($s['checks'] as $c) if ($c[0] === $t) return $c[2]; return null; };
require "$P/include/qxp-status.php";
$states = function ($s) { $o = []; foreach ($s['checks'] as $c) $o[$c[0]] = $c[1]; return $o; };
$mk("$W/a"); putenv("DRIVEMAP_ROOT=$W/a");
$s = qxp_collect();
$is('example unit: everything fine but the cabling', [$s['verdict'][0], $states($s)], ['warn', ['Card' => 'ok', 'Driver' => 'ok', 'PCIe links' => 'ok', 'PCIe errors' => 'ok', 'Drives' => 'ok', 'Cabling' => 'warn', 'Fans, LEDs, firmware' => 'info']]);
@mkdir("$W/a/boot/config/plugins/qnap-expansion", 0755, true);
file_put_contents("$W/a/boot/config/plugins/qnap-expansion/enclosures.json", '{"0000:01:00.0":[3,4,1,2]}');
$is('cabling confirmed: all fine', qxp_collect()['verdict'], ['ok', 'The enclosure works: card, driver, links and drives are fine.']);
$mk("$W/b", ['/0000:01:00.0' => ['5.0', 4, '8.0', 8]]); putenv("DRIVEMAP_ROOT=$W/b");
unlink("$W/b/sys/bus/pci/devices/0000:04:00.0/driver");
file_put_contents("$W/b/sys/bus/pci/devices/0000:03:00.0/aer_dev_correctable", "TOTAL_ERR_COR 12\n");
$s = qxp_collect(); $st = $states($s);
$is('no driver, a trained-down card and AER errors are found', [$s['verdict'][0], $st['Driver'], $st['PCIe links'], $st['PCIe errors']], ['fail', 'fail', 'warn', 'warn']);
$is('the details name them', [strpos($s['checks'][1][2], '0000:04:00.0 (no driver)') !== false, strpos($s['checks'][2][2], 'Card to slot: 5 GT/s x4 of 8 GT/s x8') !== false, strpos($s['checks'][3][2], '0000:03:00.0 correctable 12') !== false], [true, true, true]);
// counters that cannot be read are not "no errors": none readable -> info with its own wording; some readable -> counted on the readable ones
$mk("$W/n"); putenv("DRIVEMAP_ROOT=$W/n");
$s = qxp_collect(); $okTxt = $detail($s, 'PCIe errors');
foreach (glob("$W/n/sys/bus/pci/devices/*/aer_dev_*") as $f) unlink($f);
$s = qxp_collect();
$is('AER counters not readable: not "ok"', [$states($s)['PCIe errors'], strpos($detail($s, 'PCIe errors'), 'No PCIe errors counted') === false], ['info', true]);
$is('AER counters not readable: the text says what it means and what to do', $detail($s, 'PCIe errors'), 'PCIe error counters (AER) are not available for this card: the device does not report them. Nothing to do.');
$is('AER counters readable and zero: ok, unchanged text', $okTxt, 'No PCIe errors counted since boot (AER).');
$mk("$W/m"); putenv("DRIVEMAP_ROOT=$W/m");
$one = glob("$W/m/sys/bus/pci/devices/*/aer_dev_*"); unlink($one[0]);
$s = qxp_collect();
$is('AER counters: some readable and zero stays ok', $states($s)['PCIe errors'], 'ok');
// 2026-12-11: four drives taken out while the server ran (their ports keep a link, as the empty ones do); ports that do not report their top speed
$mk("$W/g", [], true); putenv("DRIVEMAP_ROOT=$W/g");
$s = qxp_collect(); $dd = explode("\n", $detail($s, 'Drives'));
$is('gone: the Drives check counts the drives that answer and the bays that lost theirs', [$states($s)['Drives'], $dd[0]], ['warn', '8 drives in 16 bays; 4 bays lost their drive since the server started.']);
$is('gone: one fact per line: what the server saw, if on purpose, if not', [count($dd), strpos($dd[1], 'HDD1, HDD6, HDD9, HDD10: no drive answers any more.') === 0, $dd[2], strpos($dd[3], 'If not, they stopped answering') === 0],
    [5, true, 'If you removed them, nothing is wrong: this note clears at the next reboot.', true]);
$is('unknown top speed: no "below the port\'s speed" finding, says why it is not compared', [strpos($detail($s, 'Drives'), 'below the port'), $dd[4]],
    [false, 'The drives\' SATA links run at 6.0 Gbps. The ports do not report their top speed (the kernel shows "<unknown>"), so the links are not compared with it.']);
$html = qxp_render($s);
$is('render: details one fact per line, escaped', [substr_count($html, '<br>'), strpos($html, '(the kernel shows &quot;&lt;unknown&gt;&quot;)') !== false, strpos($html, '<unknown>') === false], [4, true, true]);
$is('ports table: an empty bay\'s port and a gone drive\'s port carry their bay', [preg_match('#<td>2 \(ata30\)</td><td>6\.0 Gbps</td><td>HDD3</td><td>-</td>#', $html), preg_match('#<td>4 \(ata32\)</td><td>6\.0 Gbps</td><td>HDD1</td><td>drive gone</td>#', $html)], [1, 1]);
$mk("$W/s"); putenv("DRIVEMAP_ROOT=$W/s");
file_put_contents("$W/s/sys/class/ata_link/link32/sata_spd", "3.0 Gbps\n");
$s = qxp_collect();
$is('a known top speed is still compared: a slower link is found', [$states($s)['Drives'], strpos($detail($s, 'Drives'), 'SATA links below the port\'s top speed: HDD1 3.0 Gbps of 6.0 Gbps.') !== false], ['warn', true]);
exec('rm -rf ' . escapeshellarg("$W/c")); mkdir("$W/c/sys/bus/pci/devices", 0755, true); putenv("DRIVEMAP_ROOT=$W/c");
$s = qxp_collect();
$is('no card: says so', [$s['verdict'][0], $s['checks'][0][0], strpos($s['checks'][0][2], 'QXP-1600eS-A1164 for the QNAP TL-D1600S') !== false], ['fail', 'Enclosure card', true]);
$html = qxp_render(qxp_collect());
$is('render escapes and draws the checks', [strpos($html, 'No enclosure card found.') !== false, strpos($html, '<script') === false], [true, true]);
exit($fail);

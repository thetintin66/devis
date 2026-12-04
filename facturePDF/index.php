<?php
ini_set('display_errors', '0');

require('facturePDF.php');

include 'database.php';
$pdo = Database::connect();

$test = (isset($_POST['test']) && is_array($_POST['test'])) ? $_POST['test'] : array();

$nom = isset($_POST['nom']) ? $_POST['nom'] : '';
$adress = isset($_POST['adress']) ? $_POST['adress'] : '';
$mail = isset($_POST['mail']) ? $_POST['mail'] : '';

$entreprise = require dirname(__DIR__) . '/entreprise.php';
$rue = isset($entreprise['rue']) ? $entreprise['rue'] : '';
$codePostal = isset($entreprise['code_postal']) ? $entreprise['code_postal'] : '';
$ville = isset($entreprise['ville']) ? $entreprise['ville'] : '';
$email = isset($entreprise['email']) ? $entreprise['email'] : '';
$telephone = isset($entreprise['telephone']) ? $entreprise['telephone'] : '';
$nomEntreprise = isset($entreprise['nom']) ? $entreprise['nom'] : '';

$adresse = $nomEntreprise."\n".$rue."\n".$codePostal." ".$ville."\n\n".$email."\n".$telephone;
$adresseClient = $nom."\n".$adress."\n".$mail;
$pied = $rue." - ".$codePostal." ".$ville." - ".$email." - ".$telephone;

$pdf = new facturePDF($adresse, $adresseClient, $pied);

$logo = isset($entreprise['logo']) ? $entreprise['logo'] : '';
if ($logo !== '') {
	if ($logo[0] !== '/') {
		$logo = dirname(__DIR__) . '/' . $logo;
	}
	if (is_file($logo)) {
		$pdf->setLogo($logo, 10, 6, 58);
	}
}
// entete des produits
$pdf->productHeaderAddRow('Type du Produit', 85, 'L');
$pdf->productHeaderAddRow('zone', 45, 'C');
$pdf->productHeaderAddRow('Prix HT', 35, 'C');

// entete des totaux
$pdf->totalHeaderAddRow(40, 'L');
$pdf->totalHeaderAddRow(30, 'R');
// element personnalisé
$pdf->elementAdd('', 'traitEnteteProduit', 'content');
$pdf->elementAdd('', 'traitBas', 'footer');




// #2 Créer une facture
//
// numéro de facture, date, texte avant le numéro de page
$pdf->initFacture("Facture n° ".mt_rand(1, 99999)."-".mt_rand(1, 99999), $ville." le ".date("d.m.y")."");

$prix = 0;
$prix_final = 0;
$ligne = $pdo->prepare('SELECT p.type, p.prix, p.prixttc, z.zone AS zone_nom FROM prestation p LEFT JOIN zone z ON z.id_zone = p.zone WHERE p.id_ajout = ?');

foreach ($test as $raw) {
	$id = (int) $raw;
	if ($id <= 0) {
		continue;
	}
	$ligne->execute(array($id));
	$row = $ligne->fetch(PDO::FETCH_ASSOC);
	if (!$row) {
		continue;
	}
	$zoneNom = ($row['zone_nom'] === null) ? '' : $row['zone_nom'];
	$prixLigne = $row['prix'];
	$ttcLigne = ($row['prixttc'] === null || $row['prixttc'] === '') ? $prixLigne : $row['prixttc'];
	$prix += $prixLigne;
	$prix_final += $ttcLigne;
	$pdf->productAdd(array($row['type'], $zoneNom, $prixLigne));
}

$pdf->totalAdd(array($prix.' euro', 'prix HT'));
$pdf->totalAdd(array($prix_final. ' euro', 'prix TTC'));

$gabarit = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!is_file(__DIR__ . '/gabarit' . $gabarit . '.php')) {
	$gabarit = 0;
}
require('gabarit'.$gabarit.'.php');

$pdf->buildPDF();

$pdf->Output('Facture.pdf', !empty($_GET['download']) ? 'D' : 'I');

?>


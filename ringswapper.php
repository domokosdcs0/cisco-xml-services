<?php
// --- CONFIGURATION ---
$storage_dir = "/var/lib/tftpboot/rings"; // Directory where your ringtones are stored in subdirectories (pages)
$tftp_root   = "/var/lib/tftpboot";       // Root of your tftp server
$target_xml  = "/var/lib/tftpboot/ringlist.xml"; // path to your ringlist.xml
$server_ip   = "192.168.1.151:8080"; // address of the webserver
// ---------------------

header("Content-Type: text/xml");

function cleanName($filename) {
    $name = pathinfo($filename, PATHINFO_FILENAME);
    $name = str_replace(['_', '-', '.'], ' ', $name);
    return substr(ucwords($name), 0, 25);
}

// load packs
if (isset($_GET['pack'])) {
    $pack_name = $_GET['pack'];
    $source_path = $storage_dir . "/" . $pack_name;

    // Security Check
    if (!is_dir($source_path) || strpos($pack_name, '..') !== false) {
        echo "<CiscoIPPhoneText><Title>Error</Title><Prompt>Invalid Pack</Prompt></CiscoIPPhoneText>";
        exit;
    }

    // WARNING: deletes all .raw and .rwb files in tftp root
    $root_files = scandir($tftp_root);
    foreach ($root_files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($ext === 'raw' || $ext === 'rwb') {
            @unlink($tftp_root . "/" . $file);
        }
    }

    // 2. COPY NEW RINGS & BUILD XML
    $files = scandir($source_path);
    $xml_content = "<CiscoIPPhoneRingList>\n";
    $count = 0;

    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($ext === 'raw' || $ext === 'rwb') {
            
            // truncate to 50 chars
            $safe_filename = substr($file, 0, 50);
            
            // copy ringtones to root 
            copy($source_path . "/" . $file, $tftp_root . "/" . $safe_filename);
            
            // add ringtone to XML
            $xml_content .= "  <Ring>\n";
            $xml_content .= "    <DisplayName>" . cleanName($file) . "</DisplayName>\n";
            $xml_content .= "    <FileName>{$safe_filename}</FileName>\n";
            $xml_content .= "  </Ring>\n";
            $count++;
        }
        if ($count >= 50) break;
    }
    $xml_content .= "</CiscoIPPhoneRingList>";

    // 3. Save XML
    file_put_contents($target_xml, $xml_content);

    echo "<CiscoIPPhoneText>
            <Title>Ringloader</Title>
            <Prompt>Loaded $count ringtones!</Prompt>
            <Text>
                Pack: $pack_name
                Ringtones copied to root.
            </Text>
            <SoftKeyItem>
                <Name>OK</Name>
                <URL>Key:Services</URL>
                <Position>1</Position>
            </SoftKeyItem>
          </CiscoIPPhoneText>";
    exit;
}

// MAIN MENU
echo "<?xml version=\"1.0\"?>";
?>
<CiscoIPPhoneMenu>
    <Title>Ringtone Library</Title>
    <Prompt>Select Pack</Prompt>
    <?php
    if (is_dir($storage_dir)) {
        $packs = scandir($storage_dir);
        foreach ($packs as $pack) {
            if ($pack === '.' || $pack === '..') continue;
            if (is_dir($storage_dir . '/' . $pack)) {
                echo "<MenuItem>\n";
                echo "  <Name>" . substr($pack, 0, 25) . "</Name>\n";
                echo "  <URL>http://{$server_ip}" . $_SERVER['PHP_SELF'] . "?pack=" . urlencode($pack) . "</URL>\n";
                echo "</MenuItem>\n";
            }
        }
    }
    ?>
    <SoftKeyItem>
        <Name>Exit</Name>
        <URL>Key:Services</URL>
        <Position>1</Position>
    </SoftKeyItem>
</CiscoIPPhoneMenu>
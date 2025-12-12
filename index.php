<?php

/**
 * XML Phonebook Application
 */

// Configuration
$xmlFile = 'contacts.xml';
$xsdFile = 'schema.xsd';
$xslFile = 'style_html.xsl';
$jsonFile = 'contacts.json';

// 1. Load and Validate XML
function loadAndValidate($xmlPath, $xsdPath) {
    if (!file_exists($xmlPath) || !file_exists($xsdPath)) {
        die("Error: XML or XSD file not found.");
    }

    $doc = new DOMDocument();
    $doc->preserveWhiteSpace = false; 
    $doc->load($xmlPath);

    // Enable user error handling
    libxml_use_internal_errors(true);

    if (!$doc->schemaValidate($xsdPath)) {
        echo "<h2>XML Validation Errors:</h2><ul>";
        $errors = libxml_get_errors();
        foreach ($errors as $error) {
            echo "<li>Line {$error->line}: {$error->message}</li>";
        }
        echo "</ul>";
        libxml_clear_errors();
        die();
    }
    
    return $doc;
}

// 2. Sorting Function (Sorts contacts by Lastname then Firstname)
function sortContacts(DOMDocument $doc) {
    $xpath = new DOMXPath($doc);
    $contacts = $xpath->query('//contact');
    
    $contactList = [];
    foreach ($contacts as $contact) {
        $contactList[] = $contact;
    }

    usort($contactList, function($a, $b) {
        $lnameA = $a->getElementsByTagName('lastname')->item(0)->nodeValue;
        $lnameB = $b->getElementsByTagName('lastname')->item(0)->nodeValue;
        
        $res = strcasecmp($lnameA, $lnameB);
        if ($res == 0) {
             $fnameA = $a->getElementsByTagName('firstname')->item(0)->nodeValue;
             $fnameB = $b->getElementsByTagName('firstname')->item(0)->nodeValue;
             return strcasecmp($fnameA, $fnameB);
        }
        return $res;
    });
    
    $categories = $doc->getElementsByTagName('category');
    foreach ($categories as $category) {
        $catContacts = [];
        foreach ($category->getElementsByTagName('contact') as $node) {
            $catContacts[] = $node;
        }
        
        usort($catContacts, function($a, $b) {
            $nameA = $a->getElementsByTagName('lastname')->item(0)->nodeValue;
            $nameB = $b->getElementsByTagName('lastname')->item(0)->nodeValue;
            return strcasecmp($nameA, $nameB);
        });
        
        // Remove and append in order
        foreach ($catContacts as $node) {
            $category->appendChild($node); // appendChild moves the node if it's already in the doc
        }
    }
    
    return $doc;
}

// 3. Generate JSON
function generateJSON(DOMDocument $doc, $outputPath) {
    $xpath = new DOMXPath($doc);
    $contacts = $xpath->query('//contact');
    $data = [];

    foreach ($contacts as $contact) {
        $id = $contact->getAttribute('id');
        $parentCat = $contact->parentNode->getAttribute('name');
        
        $item = [
            'id' => $id,
            'category' => $parentCat,
            'firstname' => $contact->getElementsByTagName('firstname')->item(0)->nodeValue,
            'lastname' => $contact->getElementsByTagName('lastname')->item(0)->nodeValue,
            'phone' => $contact->getElementsByTagName('phone')->item(0)->nodeValue,
            'email' => $contact->getElementsByTagName('email')->item(0)->nodeValue,
            'address' => $contact->getElementsByTagName('address')->item(0)->nodeValue,
        ];
        $data[] = $item;
    }

    $json = json_encode($data, JSON_PRETTY_PRINT);
    file_put_contents($outputPath, $json);
    return $json;
}


// 4. Add Contact Function
function addContact(DOMDocument $doc, $data) {
    $categoryId = $data['category'];
    // Find or Create Category
    $xpath = new DOMXPath($doc);
    $targetCategory = null;
    $categories = $doc->getElementsByTagName('category');
    
    foreach ($categories as $cat) {
        if (strcasecmp($cat->getAttribute('name'), $categoryId) == 0) {
            $targetCategory = $cat;
            break;
        }
    }
    
    // If category doesn't exist, create it (simple implementation: append to root)
    if (!$targetCategory) {
        $targetCategory = $doc->createElement('category');
        $targetCategory->setAttribute('name', $categoryId);
        $doc->documentElement->appendChild($targetCategory);
    }

    // Generate New ID (Max ID + 1)
    $maxId = 0;
    foreach ($doc->getElementsByTagName('contact') as $c) {
        $val = (int)$c->getAttribute('id');
        if ($val > $maxId) $maxId = $val;
    }
    $newId = $maxId + 1;

    // Create Contact Node
    $newContact = $doc->createElement('contact');
    $newContact->setAttribute('id', $newId);
    
    $newContact->appendChild($doc->createElement('firstname', htmlspecialchars($data['firstname'])));
    $newContact->appendChild($doc->createElement('lastname', htmlspecialchars($data['lastname'])));
    $newContact->appendChild($doc->createElement('phone', htmlspecialchars($data['phone'])));
    $newContact->appendChild($doc->createElement('email', htmlspecialchars($data['email'])));
    $newContact->appendChild($doc->createElement('address', htmlspecialchars($data['address'])));

    $targetCategory->appendChild($newContact);
    
    return $doc;
}

// --- Main Execution ---

// Load
$dom = loadAndValidate($xmlFile, $xsdFile);

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_contact'])) {
    $dom = addContact($dom, $_POST);
    $dom->save($xmlFile);
    // Refresh to prevent resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Sort
$dom = sortContacts($dom);

// Generate JSON
$jsonOutput = generateJSON($dom, $jsonFile);



echo "<!DOCTYPE html>
<html>
<head>
    <title>Phonebook</title>
    <style>
        body { font-family: sans-serif; margin: 20px; }
        h1 { color: #333; }
        .json-box { background: #f4f4f4; padding: 15px; border: 1px solid #ddd; white-space: pre-wrap; font-family: monospace; }
        .section { margin-bottom: 40px; }
    </style>
</head>
<body>";

echo "<h1>My XML Phonebook</h1>";

// Add Contact Form
echo "<div class='section' style='background: #f9f9f9; padding: 20px; border: 1px solid #ddd; margin-bottom: 20px;'>";
echo "<h2>Add New Contact</h2>";
echo "<form method='POST' action=''>
    <div style='margin-bottom: 10px;'>
        <label>Category:</label><br>
        <input type='text' name='category' required placeholder='e.g., Friends, Work'>
    </div>
    <div style='margin-bottom: 10px;'>
        <label>First Name:</label><br>
        <input type='text' name='firstname' required>
    </div>
    <div style='margin-bottom: 10px;'>
        <label>Last Name:</label><br>
        <input type='text' name='lastname' required>
    </div>
    <div style='margin-bottom: 10px;'>
        <label>Phone:</label><br>
        <input type='text' name='phone' required>
    </div>
    <div style='margin-bottom: 10px;'>
        <label>Email:</label><br>
        <input type='email' name='email' required>
    </div>
    <div style='margin-bottom: 10px;'>
        <label>Address:</label><br>
        <input type='text' name='address'>
    </div>
    <button type='submit' name='add_contact' style='padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer;'>Add Contact</button>
</form>";
echo "</div>";

echo "<div class='section'>";
echo "<h2>Contacts (HTML Table)</h2>";

if (class_exists('XSLTProcessor')) {
    // XSLT Available
    $xsl = new DOMDocument();
    $xsl->load($xslFile);

    $proc = new XSLTProcessor();
    $proc->importStyleSheet($xsl);
    echo $proc->transformToXML($dom);
    echo "<p><em>(Rendered via XSLT)</em></p>";
} else {

    
    
    echo '<table border="1" style="border-collapse: collapse; width: 100%;">';
    echo '<thead><tr style="background-color: #f2f2f2;"><th>ID</th><th>Category</th><th>First Name</th><th>Last Name</th><th>Phone</th><th>Email</th><th>Address</th></tr></thead>';
    echo '<tbody>';
    
    // Iterate over categories and contacts to render the flat table
    $categories = $dom->getElementsByTagName('category');
    foreach ($categories as $category) {
        $catName = $category->getAttribute('name');
        foreach ($category->getElementsByTagName('contact') as $contact) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($contact->getAttribute('id')) . '</td>';
            echo '<td>' . htmlspecialchars($catName) . '</td>';
            echo '<td>' . htmlspecialchars($contact->getElementsByTagName('firstname')->item(0)->nodeValue) . '</td>';
            echo '<td>' . htmlspecialchars($contact->getElementsByTagName('lastname')->item(0)->nodeValue) . '</td>';
            echo '<td>' . htmlspecialchars($contact->getElementsByTagName('phone')->item(0)->nodeValue) . '</td>';
            echo '<td>' . htmlspecialchars($contact->getElementsByTagName('email')->item(0)->nodeValue) . '</td>';
            echo '<td>' . htmlspecialchars($contact->getElementsByTagName('address')->item(0)->nodeValue) . '</td>';
            echo '</tr>';
        }
    }
    echo '</tbody></table>';
}
echo "</div>";

echo "<div class='section'>";
echo "<h2>JSON Output (Generated from XML)</h2>";
echo "<div class='json-box'>" . htmlspecialchars($jsonOutput) . "</div>";
echo "</div>";

echo "</body></html>";
?>

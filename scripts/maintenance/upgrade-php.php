#!/opt/local/bin/php
<?php
include("/srv/tools/scripts/functions.php");

enableSuperCow();

$USERNAME = getCurrentUser();

$versions = ["82", "85"];
output("Installing PHP versions: ".implode(", ", $versions));


command("sudo port selfupdate");

$ports = explode("\n", command("sudo port installed", true));
$checked_ports = [];

foreach($ports as $port) {

	// output("port:$port");
	if(preg_match("/php([\d]*)[^ ]*/", $port, $match) && !preg_match("/^php_select/", $port)) {

		// print_r($match);

		if(count($match) === 2) {

			$existing_version = $match[1];
			$existing_port = $match[0];

			$port_id = str_replace("php".$existing_version, "", $existing_port);
			output("PHP Port: '$port_id'");


			// No longer wanted version
			if($existing_version && array_search($existing_version, $versions) === false) {

				output("$existing_port no longer needed");
				if(preg_match("/php$existing_version-fpm/", $existing_port)) {

					// print "sudo port unload php".$existing_version."-fpm\n";
					command("sudo port unload $existing_port");

				}

				// print "sudo port uninstall ".$existing_port."\n";
				command("sudo port uninstall --follow-dependencies ".$existing_port);

			}


			// Has port already been handled
			if(array_search($port_id, $checked_ports) === false) {

				$checked_ports[] = $port_id;
				foreach($versions as $version) {

					$new_port = "php".$version.$port_id;
					output("Installing $new_port");

					if($new_port === "php".$version."-fpm") {

						// print "sudo port install ".$new_port."\n";
						command("sudo port install ".$new_port);

						// print "sudo port load ".$new_port."\n";
						command("sudo port load ".$new_port);

					}

					// PHP or Extension module
					else {

						// print "sudo port install ".$new_port."\n";
						command("sudo port install ".$new_port);

					}

				}

			}

		}

	}

}


foreach($versions as $version) {

	copyFile("conf/php-".$version.".ini", "/opt/local/etc/php".$version."/php.ini", "sudo");
	copyFile("conf/php-native-".$version.".ini", "/etc/php.ini", "sudo");

	copyFile("conf/php-".$version."-fpm.conf", "/opt/local/etc/php".$version."/php-fpm.conf", "sudo");
	copyFile("conf/php-".$version."-fpm-www.conf", "/opt/local/etc/php".$version."/php-fpm.d/www.conf", "sudo");

	command("sudo sudo sed -i '' 's/###USERNAME###/$USERNAME/g' '/opt/local/etc/php".$version."/php-fpm.d/www.conf'");

	command("sudo port reload php".$version."-fpm");

}


// Set last version as apache default
command("sudo sudo sed -i '' 's/php8[0-9]/php".$version."/g' '/opt/local/etc/apache2/httpd.conf'");
command("sudo /opt/local/sbin/apachectl restart");

// Select last version
command("sudo port select --set php php".$version);

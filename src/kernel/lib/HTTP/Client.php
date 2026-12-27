<?php
/**
 * HTTP Client Class to Send and Receive data via HTTP Protocol
 *
 * @version 2.1.3 (Send files functionality added, Parse response headers)
 */
namespace Lib\HTTP;

use System\Config;

/**
 * Class Client
 *
 * @package Lib
 */
class Client {

    /**
	 * Send request and get response data
	 *
	 * @static
	 * @access public
	 * @param string $url
	 * @param string $method
	 * @param array|string|null $data
	 * @param array|null $headers
	 * @param array|null $files
	 * @return mixed
	 */
	public static function sendRequest(string $url, string $method = 'GET', array|string|null $data = '', ?array $headers = [], ?array $files = []) : array {

		# Initialize the CURL
		$handle = curl_init();

		# Define CURL Options
		$curlOptions = [
			// CURLINFO_HEADER_OUT => 1,
            CURLOPT_HEADER => 1,
			CURLOPT_RETURNTRANSFER => 1,
			CURLOPT_USERAGENT => $headers['X-User-Agent'] ?? 'Duktig.Microservice HTTP Client',

			# This is not secure, but now need to avoid certification issue
			CURLOPT_SSL_VERIFYHOST => 0,
			CURLOPT_SSL_VERIFYPEER => 0
		];

		# Set POST/PUT/DELETE Data if not GET request
		if($method != 'GET') {

			$curlOptions[CURLOPT_CUSTOMREQUEST] = strtoupper($method);


            $requestData = $data;

            /*
             * @todo Figure out this
            if(is_array($data)) {
            	$curlOptions[CURLOPT_POSTFIELDS] = http_build_query($data);
			} else {
				$curlOptions[CURLOPT_POSTFIELDS] = $data;
			}
            */

			# Files attachment
			if(!empty($files)) {

				$headers['Content-Type'] = 'multipart/form-data';

				foreach($files as $index => $file) {
					$fileObj = curl_file_create($file);
					$requestData[$index] = $fileObj;
				}
			}

			$curlOptions[CURLOPT_POSTFIELDS] = $requestData;
		}

		# Initialize headers
		if(!empty($headers)) {
			$curlOptions[CURLOPT_HTTPHEADER] = [];
			foreach($headers as $key => $value) {
				$curlOptions[CURLOPT_HTTPHEADER][] = sprintf("%s:%s", $key, $value);
			}
		}

		# Set request URL
		$curlOptions[CURLOPT_URL] = $url;

		# Set all options to CURL
		curl_setopt_array($handle, $curlOptions);

		# Execute the request and get response
		$result = curl_exec($handle);

		# Set Error/Info
		$info = (object) curl_getinfo($handle);

        // After curl_exec
        $header_size = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
        $responseHeadersStr = substr($result, 0, $header_size);
        $result = substr($result, $header_size);
		$error = curl_error($handle);

        # Close The CURL Connection
		// curl_close() deprecated in PHP 8.5 (no-op since 8.0); handle is freed when out of scope

		return [
            'headers' => static::parseResponseHeaders($responseHeadersStr),
			'result' => $result,
			'info' => $info,
			'error' => $error
		];

	}

	/**
	 * Send Request by curl binary async
	 *
	 * Command will look like:
	 *   curl -X POST -H 'Content-Type: application/json' \
	 *   -d '{"batch":[{"secret":"testsecret","uid":"some_user","event":"PHP Fork Queued Event","properties":null,"timestamp":"2013-01-30T14:34:50-08:00","context":{"library":"analytics-php"},"action":"track"}],"secret":"testsecret"}' \
	 *   -F 'fileX=@/path/to/fileX' -F 'fileY=@/path/to/fileY' \
	 *  'https://api.segment.com/v1/import' > /dev/null 2>&1 &
	 *
	 * Every value added to the command is escaped with escapeshellarg().
	 * With files, the request is sent as multipart/form-data: $data must be an array
	 * or a URL encoded string, and a Content-Type given in $headers is ignored.
	 *
	 * @static
	 * @access public
	 * @param string $url
	 * @param string $method
	 * @param array|string|null $data
	 * @param array|null $headers
	 * @param array|null $files
	 * @return void
	 */
	public static function sendRequestAsync(string $url, string $method = 'GET', array|string|null $data = '', ?array $headers = [], ?array $files = []) : void {

		# Command to execute
		$cmd = Config::get('app')['Executables']['curl'];

		# Request method
		$cmd .= " -X " . escapeshellarg($method);

		# Headers
		if(!empty($headers)) {
			foreach ($headers as $key => $value) {

				# With files, curl has to set the Content-Type itself, including the boundary
				if(!empty($files) and strcasecmp((string) $key, 'Content-Type') === 0) {
					continue;
				}

				# Example: -H 'Content-Type: application/json'";
				$cmd .= " -H " . escapeshellarg($key . ": " . $value);
			}
		}

		# Data
		if(empty($files)) {

			if(is_array($data)) {
				# --data-raw "param1=value1&param2=value2"
				$cmd .= " --data-raw " . escapeshellarg(http_build_query($data));
			} else {
				# Unlike -d, --data-raw does not read a local file when the data starts with "@"
				$cmd .= " --data-raw " . escapeshellarg((string) $data);
			}

		} else {

			# curl cannot combine --data-raw with -F, so data fields are sent as form fields
			if(is_string($data) and $data !== '') {

				if(json_validate($data)) {
					throw new \InvalidArgumentException('JSON data cannot be sent together with files');
				}

				parse_str($data, $data);
			}

			if(!empty($data)) {

				# http_build_query() flattens nested arrays into names such as "a[b]"
				foreach(explode('&', http_build_query($data)) as $pair) {
					[$name, $value] = array_map('urldecode', explode('=', $pair, 2));
					$cmd .= " --form-string " . escapeshellarg($name . "=" . $value);
				}
			}

			# -F 'fileX=@"/path/to/fileX"' -F 'fileY=@"/path/to/fileY"'
			# The quotes keep "," and ";" in a file path from being read as curl options
			foreach($files as $index => $path) {
				$cmd .= " -F " . escapeshellarg($index . '=@"' . addcslashes($path, '"\\') . '"');
			}
		}

		# URL
		$cmd .= " --url " . escapeshellarg($url);

		# Send to null (no response output)
		$cmd .= " > /dev/null 2>&1 &";

		exec($cmd);

	}

    /**
     * Parse Response Headers
     *
     * @static
     * @access private
     * @param string $headers
     * @return array
     */
    private static function parseResponseHeaders(string $headers) : array {

        $responseHeaders = [];
        $headersTmp = explode("\n", $headers);

        if(!empty($headersTmp)) {
            foreach ($headersTmp as $headerLine) {

                $headerLine = trim($headerLine);

                if(empty($headerLine)) {
                    continue;
                }

                $pos = strpos($headerLine, ':');

                if($pos !== false) {
                    $responseHeaders[
                    substr($headerLine, 0, $pos)
                    ] = trim(substr($headerLine, $pos+1));
                }

            }
        }

        return $responseHeaders;
    }

}

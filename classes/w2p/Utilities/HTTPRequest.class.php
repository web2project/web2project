<?php

/**
 * web2Project implementation of an HTTP handler
 *
 * Sends a POST, as form fields (processRequest()) or as JSON (sendJson()),
 * and returns the response body, or false when the request fails. With a
 * timeout, a server that doesn't answer can't hold up the caller (the update
 * check runs from cron) for longer than that.
 *
 * @package web2project\utilities
 */

class w2p_Utilities_HTTPRequest {
    /** @var string */
    private $url = '';
    /** @var array */
    private $urlParams = array();
    /** @var int */
    private $timeout = 0;

    /**
     * A request to $url; $timeout is in seconds (0 for none).
     *
     * @param string $url
     * @param int    $timeout seconds to wait for the whole request; 0 waits as long as PHP does
     */
    public function __construct($url = '', $timeout = 0)
    {
        $this->url = $url;
        $this->timeout = (int) $timeout;
    }

    /**
     * Sets the parameters to send.
     *
     * @return void
     */
    public function addParameters($urlParams)
    {
        $this->urlParams = $urlParams;
    }

    /**
     * POSTs the parameters from addParameters() as form fields.
     */
    public function processRequest()
    {
        return $this->_post(http_build_query($this->urlParams), 'application/x-www-form-urlencoded');
    }

    /**
     * POSTs $data as a JSON body.
     */
    public function sendJson($data)
    {
        return $this->_post(json_encode($data), 'application/json');
    }

    /**
     * Posts the body, with curl or PHP's own HTTP stream; returns the
     * response, or false.
     */
    protected function _post($body, $contentType)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($this->url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: ' . $contentType));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            if ($this->timeout > 0) {
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->timeout);
                curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
            }
            $response = curl_exec($ch);
            curl_close($ch);

            return $response;
        }

        /*
         * Without cURL, PHP's own HTTP stream sends the same POST.
         *   (After Wez Furlong, http://netevil.org/blog/2006/nov/http-post-from-php-without-curl)
         */
        $ctx = stream_context_create($this->_streamOptions($body, $contentType));
        $fp = @fopen($this->url, 'rb', false, $ctx);
        if (!$fp) {
            return false;
        }
        $response = @stream_get_contents($fp);
        fclose($fp);

        return $response;
    }

    /**
     * The stream context options for the request without cURL.
     *
     * @return array
     */
    protected function _streamOptions($body, $contentType)
    {
        $http = array(
            'method'        => 'POST',
            'header'        => 'Content-Type: ' . $contentType . "\r\n" .
                               'Content-Length: ' . strlen($body) . "\r\n",
            'content'       => $body,
            'ignore_errors' => true,
        );
        if ($this->timeout > 0) {
            $http['timeout'] = $this->timeout;
        }

        return array('http' => $http);
    }
}

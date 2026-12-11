<?php

/**
 * security.txt (RFC 9116) for Bludit.
 * Serves /.well-known/security.txt from the settings of the plugin.
 */
class pluginSecurityTxt extends Plugin {

	public function init()
	{
		$this->dbFields = array(
			'contact'=>'',
			'expires'=>'',
			'languages'=>'en',
			'policy'=>'',
			'encryption'=>'',
			'acknowledgments'=>'',
			'hiring'=>''
		);
	}

	public function install($position=0)
	{
		parent::install($position);
		// The standard recommends an expiry date less than a year ahead
		return $this->setField('expires', gmdate('Y-m-d', strtotime('+364 days')));
	}

	public function form()
	{
		global $L;

		$html  = '<div class="alert alert-primary" role="alert">';
		$html .= $this->description();
		$html .= '</div>';

		$expires = $this->expiryTime();
		if ($this->securityTxt() === '') {
			$html .= '<div class="alert alert-warning" role="alert">'.$L->get('sectxt-not-published').'</div>';
		} else {
			$url = DOMAIN_BASE.'.well-known/security.txt';
			$html .= '<div><label>'.$L->get('sectxt-published').'</label>';
			$html .= '<a href="'.$url.'" target="_blank" rel="noopener">'.$url.'</a></div>';
		}
		if ($expires !== false && $expires < strtotime('+30 days')) {
			$html .= '<div class="alert alert-danger" role="alert">'.$L->get('sectxt-expiring').'</div>';
		}

		$html .= '<div>';
		$html .= '<label for="jscontact">'.$L->get('sectxt-contact').'</label>';
		$html .= '<textarea name="contact" id="jscontact" rows="3">'.$this->getValue('contact').'</textarea>';
		$html .= '<span class="tip">'.$L->get('sectxt-contact-tip').'</span>';
		$html .= '</div>';

		$html .= $this->input('expires', 'date');
		$html .= $this->input('languages');
		$html .= $this->input('policy', 'url');
		$html .= $this->input('encryption', 'url');
		$html .= $this->input('acknowledgments', 'url');
		$html .= $this->input('hiring', 'url');

		return $html;
	}

	private function input($field, $type='text')
	{
		global $L;

		$html  = '<div>';
		$html .= '<label for="js'.$field.'">'.$L->get('sectxt-'.$field).'</label>';
		$html .= '<input class="form-control" name="'.$field.'" id="js'.$field.'" type="'.$type.'" value="'.$this->getValue($field).'">';
		$html .= '<span class="tip">'.$L->get('sectxt-'.$field.'-tip').'</span>';
		$html .= '</div>';

		return $html;
	}

	public function beforeAll()
	{
		// RFC 9116 location, plus the legacy one in the site root
		if ($this->webhook('.well-known/security.txt') || $this->webhook('security.txt')) {
			$text = $this->securityTxt();
			if ($text !== '') {
				header('Content-Type: text/plain; charset=utf-8');
				echo $text;
				exit(0);
			}
		}
	}

	private function value($field)
	{
		return trim($this->getValue($field, false));
	}

	// The date is valid until the end of the chosen day (UTC)
	private function expiryTime()
	{
		$date = $this->value('expires');
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			return false;
		}

		return strtotime($date.' 23:59:59 UTC');
	}

	// E-mail addresses get the "mailto:" prefix; anything that is not a valid URI is dropped
	private function contacts()
	{
		$list = array();
		foreach (preg_split('/\R/', $this->value('contact')) as $line) {
			$line = trim($line);
			if (filter_var($line, FILTER_VALIDATE_EMAIL)) {
				$list[] = 'mailto:'.$line;
			} elseif ($this->isContactUri($line)) {
				$list[] = $line;
			}
		}

		return $list;
	}

	private function isHttpsUrl($value)
	{
		return stripos($value, 'https://') === 0 && filter_var($value, FILTER_VALIDATE_URL) !== false;
	}

	private function isContactUri($value)
	{
		if (stripos($value, 'mailto:') === 0) {
			return filter_var(substr($value, 7), FILTER_VALIDATE_EMAIL) !== false;
		}
		if (stripos($value, 'tel:') === 0) {
			return preg_match('/^tel:\+?[0-9().-]*[0-9][0-9().-]*$/i', $value) === 1;
		}

		return $this->isHttpsUrl($value);
	}

	// Returns an empty string until both required fields (Contact, Expires) are valid
	private function securityTxt()
	{
		$contacts = $this->contacts();
		$expires = $this->expiryTime();
		if (empty($contacts) || $expires === false) {
			return '';
		}

		$lines = array();
		foreach ($contacts as $contact) {
			$lines[] = 'Contact: '.$contact;
		}
		$lines[] = 'Expires: '.gmdate('Y-m-d\TH:i:s\Z', $expires);

		$languages = $this->value('languages');
		if (preg_match('/^[A-Za-z0-9-]+(\s*,\s*[A-Za-z0-9-]+)*$/', $languages)) {
			$lines[] = 'Preferred-Languages: '.$languages;
		}

		$links = array(
			'Policy'=>'policy',
			'Encryption'=>'encryption',
			'Acknowledgments'=>'acknowledgments',
			'Hiring'=>'hiring'
		);
		foreach ($links as $name=>$field) {
			$url = $this->value($field);
			if ($this->isHttpsUrl($url)) {
				$lines[] = $name.': '.$url;
			}
		}

		if (stripos(DOMAIN_BASE, 'https://') === 0) {
			$lines[] = 'Canonical: '.DOMAIN_BASE.'.well-known/security.txt';
		}

		return implode("\n", $lines)."\n";
	}

}

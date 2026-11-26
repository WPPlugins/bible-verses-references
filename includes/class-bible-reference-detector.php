<?php

if ( ! defined( 'ABSPATH' ) && ! defined( 'BVR_RUNNING_TESTS' ) ) {
	exit;
}

/**
 * Detecta referências bíblicas em nós de texto HTML sem corromper atributos ou tags protegidas.
 */
class Bible_Reference_Detector {

	/**
	 * Regex compilada para detecção de referências bíblicas.
	 *
	 * @var string|null
	 */
	private static $regex = null;

	/**
	 * Retorna todos os nomes e abreviações de livros bíblicos suportados (pt_BR e en_US).
	 *
	 * @return string[]
	 */
	public static function get_book_aliases() {
		$ordinal_books = array(
			array( 1, array( 'Samuel', 'Sm', 'Sam', 'Sa' ) ),
			array( 2, array( 'Samuel', 'Sm', 'Sam', 'Sa' ) ),
			array( 1, array( 'Reis', 'Rs', 'Re', 'Kings', 'Ki', 'King', 'Kin', 'Kngs' ) ),
			array( 2, array( 'Reis', 'Rs', 'Re', 'Kings', 'Ki', 'King', 'Kin', 'Kngs' ) ),
			array( 1, array( 'Crônicas', 'Cronicas', 'Cr', 'Cro', 'Chronicles', 'Ch', 'Chr', 'Chron' ) ),
			array( 2, array( 'Crônicas', 'Cronicas', 'Cr', 'Cro', 'Chronicles', 'Ch', 'Chr', 'Chron' ) ),
			array( 1, array( 'Coríntios', 'Corintios', 'Corinthians', 'Co', 'Cor' ) ),
			array( 2, array( 'Coríntios', 'Corintios', 'Corinthians', 'Co', 'Cor' ) ),
			array( 1, array( 'Tessalonicenses', 'Thessalonians', 'Ts', 'Th', 'Thess', 'Thes' ) ),
			array( 2, array( 'Tessalonicenses', 'Thessalonians', 'Ts', 'Th', 'Thess', 'Thes' ) ),
			array( 1, array( 'Timóteo', 'Timoteo', 'Timothy', 'Tm', 'Ti', 'Tim' ) ),
			array( 2, array( 'Timóteo', 'Timoteo', 'Timothy', 'Tm', 'Ti', 'Tim' ) ),
			array( 1, array( 'Pedro', 'Peter', 'Pe', 'Pet' ) ),
			array( 2, array( 'Pedro', 'Peter', 'Pe', 'Pet' ) ),
			array( 1, array( 'João', 'Joao', 'John', 'Jo', 'Joh', 'Jn' ) ),
			array( 2, array( 'João', 'Joao', 'John', 'Jo', 'Joh', 'Jn' ) ),
			array( 3, array( 'João', 'Joao', 'John', 'Jo', 'Joh', 'Jn' ) ),
		);

		$numeral_map = array(
			1 => array( '1', '1ª', '1º', 'I' ),
			2 => array( '2', '2ª', '2º', 'II' ),
			3 => array( '3', '3ª', '3º', 'III' ),
		);

		$aliases = array(
			// Antigo Testamento (pt_BR + en_US)
			'Gênesis', 'Genesis', 'Gn', 'Ge', 'Gen',
			'Êxodo', 'Exodo', 'Exodus', 'Ex', 'Exo',
			'Levítico', 'Levitico', 'Leviticus', 'Lv', 'Le', 'Lev',
			'Números', 'Numeros', 'Numbers', 'Nm', 'Nu', 'Num',
			'Deuteronômio', 'Deuteronomio', 'Deuteronomy', 'Dt', 'Deut', 'Deu',
			'Josué', 'Josue', 'Joshua', 'Js', 'Jos', 'Josh',
			'Juízes', 'Juizes', 'Judges', 'Jz', 'Jg', 'Jud', 'Jdg', 'Jdgs', 'Judg',
			'Rute', 'Ruth', 'Rt', 'Ru', 'Rut',
			'Esdras', 'Ezra', 'Ed', 'Ezr',
			'Neemias', 'Nehemiah', 'Ne', 'Neh',
			'Ester', 'Esther', 'Et', 'Es', 'Est', 'Esth',
			'Jó', 'Job', 'Jb',
			'Salmos', 'Salmo', 'Psalms', 'Psalm', 'Sl', 'Ps', 'Psa', 'Pss',
			'Provérbios', 'Proverbios', 'Proverbs', 'Pv', 'Pro', 'Pr', 'Prov',
			'Eclesiastes', 'Ecclesiastes', 'Ec', 'Ecc',
			'Cantares de Salomão', 'Cântico dos Cânticos', 'Cantico dos Canticos', 'Cantares',
			'Song of Solomon', 'Song of Songs', 'SongOfSongs', 'SOS', 'Ct', 'Cc',
			'Isaías', 'Isaias', 'Isaiah', 'Is', 'Isa',
			'Jeremias', 'Jeremiah', 'Jr', 'Je', 'Jer',
			'Lamentações', 'Lamentacoes', 'Lamentations', 'Lm', 'La', 'Lam', 'Lament',
			'Ezequiel', 'Ezekiel', 'Ez', 'Ek', 'Ezek', 'Eze',
			'Daniel', 'Dn', 'Da', 'Dan', 'Dl', 'Dnl',
			'Oséias', 'Oseias', 'Hosea', 'Os', 'Ho', 'Hos',
			'Joel', 'Jl', 'Joe',
			'Amós', 'Amos', 'Am', 'Amo',
			'Obadias', 'Obadiah', 'Ob', 'Oba', 'Obd', 'Odbh',
			'Jonas', 'Jonah', 'Jn', 'Jh', 'Jon', 'Jnh',
			'Miquéias', 'Miqueias', 'Micah', 'Mq', 'Mi', 'Mic',
			'Naum', 'Nahum', 'Na', 'Nah',
			'Habacuque', 'Habakkuk', 'Hc', 'Hb', 'Hab', 'Hk', 'Habk',
			'Sofonias', 'Zephaniah', 'Sf', 'Zp', 'Zep', 'Zeph',
			'Ageu', 'Haggai', 'Ag', 'Ha', 'Hag', 'Hagg',
			'Zacarias', 'Zechariah', 'Zc', 'Zech', 'Zec',
			'Malaquias', 'Malachi', 'Ml', 'Mal', 'Mlc',
			// Novo Testamento (pt_BR + en_US)
			'Mateus', 'Matthew', 'Mt', 'Matt', 'Mat',
			'Marcos', 'Mark', 'Mc', 'Mk', 'Mrk',
			'Lucas', 'Luke', 'Lc', 'Lk', 'Luk', 'Lu',
			'João', 'Joao', 'John', 'Jo', 'Joh',
			'Atos dos Apóstulos', 'Atos dos Apostolos', 'Atos', 'Acts', 'At', 'Ac', 'Act',
			'Romanos', 'Romans', 'Rm', 'Ro', 'Rom', 'Rmn', 'Rmns',
			'Gálatas', 'Galatas', 'Galatians', 'Gl', 'Ga', 'Gal', 'Gltns',
			'Efésios', 'Efesios', 'Ephesians', 'Ef', 'Ep', 'Eph', 'Ephn',
			'Filipenses', 'Philippians', 'Fp', 'Phi', 'Phil',
			'Colossenses', 'Colossians', 'Cl', 'Col', 'Colo', 'Cln', 'Clns',
			'Tito', 'Titus', 'Tt', 'Ti', 'Tit', 'Ts',
			'Filemom', 'Filemon', 'Philemon', 'Fm', 'Pm', 'Phile', 'Philm',
			'Hebreus', 'Hebrews', 'Hb', 'He', 'Heb', 'Hw',
			'Tiago', 'James', 'Tg', 'Jm', 'Jam', 'Jas', 'Ja',
			'Judas', 'Jude', 'Jd',
			'Apocalipse', 'Revelation', 'Ap', 'Apc', 'Re', 'Rev', 'Rvltn',
		);

		foreach ( $ordinal_books as $entry ) {
			list( $number, $names ) = $entry;
			foreach ( $names as $name ) {
				foreach ( $numeral_map[ $number ] as $numeral ) {
					$aliases[] = $numeral . $name;
					$aliases[] = $numeral . ' ' . $name;
				}
			}
		}

		$aliases = array_values( array_unique( $aliases ) );

		// Ordena do maior para o menor para que nomes compostos e ordinais casem antes de abreviações curtas.
		usort(
			$aliases,
			function ( $a, $b ) {
				$len_diff = mb_strlen( $b, 'UTF-8' ) - mb_strlen( $a, 'UTF-8' );
				return 0 !== $len_diff ? $len_diff : strcmp( $a, $b );
			}
		);

		return $aliases;
	}

	/**
	 * Retorna a regex compilada para casar referências bíblicas válidas.
	 *
	 * Exige capítulo + separador (: ou .) + versículo(s), evitando falsos positivos
	 * como "Dia 10", "Capítulo 2" ou nomes isolados de livros.
	 *
	 * @return string
	 */
	public static function get_regex() {
		if ( null !== self::$regex ) {
			return self::$regex;
		}

		$escaped = array_map(
			function ( $alias ) {
				$quoted = preg_quote( $alias, '/' );
				// Permite espaços flexíveis em nomes compostos (ex.: "1 Samuel", "Cantares de Salomão").
				return str_replace( ' ', '\s+', $quoted );
			},
			self::get_book_aliases()
		);

		$books_pattern = '(?:' . implode( '|', $escaped ) . ')';

		// Segmento de versículos: 16 | 16-18 | 16-18,20 | 7:25-8:1
		$verse_part = '\d{1,3}(?:\s*[—–-]\s*\d{1,3}(?::\d{1,3})?)?';
		$chapter_verses = '\d{1,3}\s*[:.]\s*' . $verse_part . '(?:\s*,\s*' . $verse_part . ')*';
		$extra_passages = '(?:\s*;\s*' . $chapter_verses . ')*';

		self::$regex = '/(?<![\p{L}\p{N}])(' . $books_pattern . '\.?\s+' . $chapter_verses . $extra_passages . ')(?![\p{L}\p{N}])/iu';

		return self::$regex;
	}

	/**
	 * Normaliza uma referência para envio à API (substitui '.' entre dígitos por ':' e travessões por '-').
	 *
	 * @param string $raw_reference Referência exatamente como escrita no texto.
	 * @return string
	 */
	public static function normalize_reference( $raw_reference ) {
		$normalized = preg_replace( '/(\d)\s*\.\s*(\d)/', '$1:$2', $raw_reference );
		$normalized = str_replace( array( '—', '–' ), '-', $normalized );
		$normalized = preg_replace( '/\s+/', ' ', trim( $normalized ) );
		return $normalized;
	}

	/**
	 * Processa um fragmento HTML envolvendo referências bíblicas em <cite class="bvr-ref">.
	 *
	 * @param string $html      Conteúdo HTML de entrada.
	 * @param bool   $show_icon Se deve adicionar a classe de ícone indicador.
	 * @return array{content: string, count: int}
	 */
	public function process_html( $html, $show_icon = true ) {
		if ( ! is_string( $html ) || '' === $html || ! preg_match( '/\d/', $html ) ) {
			return array(
				'content' => $html,
				'count'   => 0,
			);
		}

		if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'DOMXPath' ) ) {
			return $this->process_plain_fallback( $html, $show_icon );
		}

		$dom  = new DOMDocument( '1.0', 'UTF-8' );
		$prev = libxml_use_internal_errors( true );

		$wrapped = '<?xml encoding="UTF-8"><div id="bvr-root">' . $html . '</div>';
		$loaded  = $dom->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );

		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		if ( ! $loaded ) {
			return array(
				'content' => $html,
				'count'   => 0,
			);
		}

		$xpath = new DOMXPath( $dom );
		$query = '//text()['
			. 'not(ancestor::a) and '
			. 'not(ancestor::cite) and '
			. 'not(ancestor::code) and '
			. 'not(ancestor::pre) and '
			. 'not(ancestor::script) and '
			. 'not(ancestor::style) and '
			. 'not(ancestor::textarea) and '
			. 'not(ancestor::h1) and '
			. 'not(ancestor::h2) and '
			. 'not(ancestor::h3) and '
			. 'not(ancestor::h4) and '
			. 'not(ancestor::h5) and '
			. 'not(ancestor::h6) and '
			. 'not(ancestor::*[contains(concat(" ", normalize-space(@class), " "), " no-bible-ref ")])'
			. ']';

		$text_nodes = $xpath->query( $query );
		if ( false === $text_nodes || 0 === $text_nodes->length ) {
			return array(
				'content' => $html,
				'count'   => 0,
			);
		}

		$regex      = self::get_regex();
		$count      = 0;
		$cite_class = $show_icon ? 'bvr-ref bvr-ref--icon' : 'bvr-ref';

		// Copia para array pois o DOM será mutado durante a iteração.
		$nodes = array();
		foreach ( $text_nodes as $node ) {
			$nodes[] = $node;
		}

		foreach ( $nodes as $text_node ) {
			$text = $text_node->nodeValue;
			if ( '' === $text || ! preg_match( '/\d/', $text ) ) {
				continue;
			}

			if ( ! preg_match_all( $regex, $text, $matches, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}

			$parent   = $text_node->parentNode;
			$fragment = $dom->createDocumentFragment();
			$cursor   = 0;

			foreach ( $matches[1] as $match ) {
				$raw_ref = $match[0];
				$offset  = $match[1];

				if ( $offset > $cursor ) {
					$fragment->appendChild( $dom->createTextNode( substr( $text, $cursor, $offset - $cursor ) ) );
				}

				$cite = $dom->createElement( 'cite' );
				$cite->setAttribute( 'class', $cite_class );
				$cite->setAttribute( 'data-ref', self::normalize_reference( $raw_ref ) );
				$cite->setAttribute( 'tabindex', '0' );
				$cite->setAttribute( 'role', 'button' );
				$cite->setAttribute( 'aria-haspopup', 'dialog' );
				$cite->appendChild( $dom->createTextNode( $raw_ref ) );

				$fragment->appendChild( $cite );
				$cursor = $offset + strlen( $raw_ref );
				++$count;
			}

			if ( $cursor < strlen( $text ) ) {
				$fragment->appendChild( $dom->createTextNode( substr( $text, $cursor ) ) );
			}

			$parent->replaceChild( $fragment, $text_node );
		}

		// Se nenhuma referência foi encontrada, preserva o HTML original intacto.
		if ( 0 === $count ) {
			return array(
				'content' => $html,
				'count'   => 0,
			);
		}

		$root = $dom->getElementById( 'bvr-root' );
		if ( ! $root ) {
			return array(
				'content' => $html,
				'count'   => 0,
			);
		}

		$output = '';
		foreach ( $root->childNodes as $child ) {
			$output .= $dom->saveHTML( $child );
		}

		return array(
			'content' => $output,
			'count'   => $count,
		);
	}

	/**
	 * Fallback caso a extensão DOM não esteja disponível no servidor.
	 *
	 * @param string $html      Conteúdo HTML.
	 * @param bool   $show_icon Se deve exibir o ícone.
	 * @return array{content: string, count: int}
	 */
	private function process_plain_fallback( $html, $show_icon ) {
		$count      = 0;
		$cite_class = $show_icon ? 'bvr-ref bvr-ref--icon' : 'bvr-ref';

		$processed = preg_replace_callback(
			self::get_regex(),
			function ( $matches ) use ( &$count, $cite_class ) {
				++$count;
				$raw_ref  = $matches[1];
				$data_ref = htmlspecialchars( self::normalize_reference( $raw_ref ), ENT_QUOTES, 'UTF-8' );
				$safe_raw = htmlspecialchars( $raw_ref, ENT_QUOTES, 'UTF-8' );
				return '<cite class="' . $cite_class . '" data-ref="' . $data_ref . '" tabindex="0" role="button" aria-haspopup="dialog">' . $safe_raw . '</cite>';
			},
			$html
		);

		return array(
			'content' => null !== $processed ? $processed : $html,
			'count'   => $count,
		);
	}
}

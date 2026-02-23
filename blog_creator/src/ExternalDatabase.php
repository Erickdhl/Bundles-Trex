<?php

namespace Drupal\blog_creator;

use Drupal\Core\Site\Settings;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

class ExternalDatabase {

    protected LoggerChannelFactoryInterface $loggerFactory;

    public function __construct(LoggerChannelFactoryInterface $logger_factory) {
        $this->loggerFactory = $logger_factory;
    }

    // 1. Conexión a la base de datos de referencias
    public function connectionProgram() {
        
        // Obtenemos credenciales desde settings.php
        $host = Settings::get('db_host');
        $user = Settings::get('db_user');
        $pass = Settings::get('db_pass');
        //$name = Settings::get('db_name_es');//recuperando database de referencias en español
        $name = Settings::get('db_name_en');//recuperando database de referencias en ingles

        $mysqli = new \mysqli($host, $user, $pass, $name);
        
        if (! $mysqli->set_charset('utf8mb4')) {
            $this->loggerFactory->get('blog_creator')->notice(
                'No se pudo establecer el charset utf8mb4 en la conexión externa: @error',
                ['@error' => $mysqli->error]
            );
        }

        return $mysqli;
    }


    /**
     * Busca hasta 2 blogs de referencia en blogs_referencias:
     *  - Primero con coincidencia 100% (todas las palabras AND).
     *  - Si no encuentra, con coincidencia ≥75% (pares OR).
     * Devuelve un bloque listo para el prompt, o cadena vacía.
     */
    public function getReferencesFromDatabaseProgram(string $topic): string {
        // 1) Conexión
        try {
            $conn = $this->connectionProgram();
        }
        catch (\RuntimeException $e) {
            $this->loggerFactory->get('blog_creator')->error('Falló la conexión a la BD externa: @msg', ['@msg' => $e->getMessage()]);
            return '';
        }

        // 2) Normalizar y tokenizar
        $normalize = function(string $str): string {
            $str = mb_strtolower($str, 'UTF-8');
            $map = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u',
                    'à'=>'a','è'=>'e','ì'=>'i','ò'=>'o','ù'=>'u',
                    'ä'=>'a','ë'=>'e','ï'=>'i','ö'=>'o','ü'=>'u',
                    'ñ'=>'n'];
            $str = strtr($str, $map);
            return preg_replace('/[^a-z0-9\s]/', '', $str);
        };
        $stop_words = ['los','las','de','del','en','el','la','y','que','por','para','con','un','una','al','lo','se','su','sus','es','e','o'];
        $raw   = preg_split('/\s+/', $normalize($topic));
        $words = array_values(array_filter($raw, fn($w) => strlen($w) > 2 && !in_array($w, $stop_words, TRUE)));
        if (empty($words)) {
            $conn->close();
            $this->loggerFactory->get('blog_creator')->notice('No hay palabras clave útiles para generar referencias del tema: @tema', ['@tema' => $topic]);
            return '';
        }

        // 3) Construir cláusulas
        $clauses_all = array_map(fn($w) => "LOWER(titulo) LIKE '%" . $conn->real_escape_string($w) . "%'", $words);
        $clauses_two = [];
        if (count($words) >= 2) {
            for ($i = 0; $i < count($words); $i++) {
            for ($j = $i + 1; $j < count($words); $j++) {
                $w1 = $conn->real_escape_string($words[$i]);
                $w2 = $conn->real_escape_string($words[$j]);
                $clauses_two[] = "(LOWER(titulo) LIKE '%{$w1}%' AND LOWER(titulo) LIKE '%{$w2}%')";
            }
            }
        }

        // 4) Consulta 100% (AND)
        $selected = [];
        $sql_exact = "
            SELECT titulo, contenido
            FROM blogs_referencias
            WHERE " . implode(' AND ', $clauses_all) . "
            ORDER BY creado_en DESC
            LIMIT 2
        ";
        if ($res1 = $conn->query($sql_exact)) {
            while ($row = $res1->fetch_assoc()) {
            $selected[] = $row;
            }
        }

        // 5) Consulta ≥75% (OR) si no hubo exactas
        if (empty($selected) && !empty($clauses_two)) {
            $sql_part = "
            SELECT titulo, contenido
            FROM blogs_referencias
            WHERE " . implode(' OR ', $clauses_two) . "
            ORDER BY creado_en DESC
            LIMIT 2
            ";
            if ($res2 = $conn->query($sql_part)) {
            while ($row = $res2->fetch_assoc()) {
                $selected[] = $row;
            }
            }
        }

        // 6) Cierre de conexión
        $conn->close();

        // 7) Formateo para prompt
        if (empty($selected)) {
            $this->loggerFactory->get('blog_creator')->notice('Creacion sin referencias. No se encontraron referencias para este tema: @tema',['@tema' => $topic]);
            return '';
        }
        $references = '';
        $total_len  = 0;
        $max_len    = 12000;  // ~3K tokens
        foreach ($selected as $row) {
            $t = trim($row['titulo']);
            $c = trim($row['contenido']);
            if (mb_strlen($c) > 6000) {
            $c = mb_substr($c, 0, 6000) . '...';
            }
            $entry  = "Referencia confiable:\n";
            $entry .= "Título: \"{$t}\"\n\n";
            $entry .= "Contenido:\n{$c}\n\n";
            if ($total_len + strlen($entry) <= $max_len) {
            $references .= $entry;
            $total_len  += strlen($entry);
            } else {
            break;
            }
        }

        $this->loggerFactory->get('blog_creator')->notice('Bloque de referencias generado: @refs',['@refs' => $references]);

        return $references;
    }


    #################################################################################################################

    // 1. Conexión a la base de datos de referencias
    public function connectionGenerate() {
        
        // Obtenemos credenciales desde settings.php
        $host = Settings::get('db_host');
        $user = Settings::get('db_user');
        $pass = Settings::get('db_pass');
        //$name = Settings::get('db_name_es');//recuperando database de referencias en español
        $name = Settings::get('db_name_en');//recuperando database de referencias en ingles

        try {
            $mysqli = new \mysqli($host, $user, $pass, $name);
        }
            catch (\mysqli_sql_exception $e) {
            // Ahora sí lo convertimos en RuntimeException para unificar:
            throw new \RuntimeException('No se pudo conectar a la BD externa: ' . $e->getMessage(), $e->getCode(), $e);
        }
        
        if (! $mysqli->set_charset('utf8mb4')) {
            $this->loggerFactory->get('blog_creator')->notice(
                'No se pudo establecer el charset utf8mb4 en la conexión externa: @error',
                ['@error' => $mysqli->error]
            );
        }

        return $mysqli;
    }


    /**
     * Busca hasta 2 blogs de referencia en blogs_referencias:
     *  - Primero con coincidencia 100% (todas las palabras AND).
     *  - Si no encuentra, con coincidencia ≥75% (pares OR).
     * Devuelve un bloque listo para el prompt, o cadena vacía.
     */
    public function getReferencesFromDatabaseGenerate(string $topic): string {
        // 1) Conexión
        try {
            $conn = $this->connectionGenerate();
        }
        catch (\RuntimeException $e) {
            $this->loggerFactory->get('blog_creator')->error('Falló la conexión a la BD externa: @msg', ['@msg' => $e->getMessage()]);
            throw $e;
        }

        // 2) Normalizar y tokenizar
        $normalize = function(string $str): string {
            $str = mb_strtolower($str, 'UTF-8');
            $map = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u',
                    'à'=>'a','è'=>'e','ì'=>'i','ò'=>'o','ù'=>'u',
                    'ä'=>'a','ë'=>'e','ï'=>'i','ö'=>'o','ü'=>'u',
                    'ñ'=>'n'];
            $str = strtr($str, $map);
            return preg_replace('/[^a-z0-9\s]/', '', $str);
        };
        $stop_words = ['los','las','de','del','en','el','la','y','que','por','para','con','un','una','al','lo','se','su','sus','es','e','o'];
        $raw   = preg_split('/\s+/', $normalize($topic));
        $words = array_values(array_filter($raw, fn($w) => strlen($w) > 2 && !in_array($w, $stop_words, TRUE)));
        if (empty($words)) {
            $conn->close();
            $this->loggerFactory->get('blog_creator')->notice('No hay palabras clave útiles para generar referencias del tema: @tema', ['@tema' => $topic]);
            return '';
        }

        // 3) Construir cláusulas
        $clauses_all = array_map(fn($w) => "LOWER(titulo) LIKE '%" . $conn->real_escape_string($w) . "%'", $words);
        $clauses_two = [];
        if (count($words) >= 2) {
            for ($i = 0; $i < count($words); $i++) {
            for ($j = $i + 1; $j < count($words); $j++) {
                $w1 = $conn->real_escape_string($words[$i]);
                $w2 = $conn->real_escape_string($words[$j]);
                $clauses_two[] = "(LOWER(titulo) LIKE '%{$w1}%' AND LOWER(titulo) LIKE '%{$w2}%')";
            }
            }
        }

        // 4) Consulta 100% (AND)
        $selected = [];
        $sql_exact = "
            SELECT titulo, contenido
            FROM blogs_referencias
            WHERE " . implode(' AND ', $clauses_all) . "
            ORDER BY creado_en DESC
            LIMIT 2
        ";
        if ($res1 = $conn->query($sql_exact)) {
            while ($row = $res1->fetch_assoc()) {
            $selected[] = $row;
            }
        }

        // 5) Consulta ≥75% (OR) si no hubo exactas
        if (empty($selected) && !empty($clauses_two)) {
            $sql_part = "
            SELECT titulo, contenido
            FROM blogs_referencias
            WHERE " . implode(' OR ', $clauses_two) . "
            ORDER BY creado_en DESC
            LIMIT 2
            ";
            if ($res2 = $conn->query($sql_part)) {
            while ($row = $res2->fetch_assoc()) {
                $selected[] = $row;
            }
            }
        }

        // 6) Cierre de conexión
        $conn->close();

        // 7) Formateo para prompt
        if (empty($selected)) {
            $this->loggerFactory->get('blog_creator')->notice('Creacion sin referencias. No se encontraron referencias para este tema: @tema',['@tema' => $topic]);
            return '';
        }
        $references = '';
        $total_len  = 0;
        $max_len    = 12000;  // ~3K tokens
        foreach ($selected as $row) {
            $t = trim($row['titulo']);
            $c = trim($row['contenido']);
            if (mb_strlen($c) > 6000) {
            $c = mb_substr($c, 0, 6000) . '...';
            }
            $entry  = "Referencia confiable:\n";
            $entry .= "Título: \"{$t}\"\n\n";
            $entry .= "Contenido:\n{$c}\n\n";
            if ($total_len + strlen($entry) <= $max_len) {
            $references .= $entry;
            $total_len  += strlen($entry);
            } else {
            break;
            }
        }

        $this->loggerFactory->get('blog_creator')->notice('Bloque de referencias generado: @refs',['@refs' => $references]);

        return $references;
    }


    

}
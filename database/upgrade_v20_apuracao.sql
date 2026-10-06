-- Desenvolvido por @alequizao - WhatsApp 5582988717072
-- v20: apuracao de votos por municipio, zona e secao (fonte: TSE, eleicao 04/10/2026).
-- Uma linha por secao e cargo (6 = Dep. Federal, 7 = Dep. Estadual). Reimportavel: o sync faz REPLACE.
CREATE TABLE IF NOT EXISTS apuracao_secoes (
  cd_municipio   INT NOT NULL,
  nm_municipio   VARCHAR(120) NOT NULL DEFAULT '',
  zona           INT NOT NULL,
  secao          INT NOT NULL,
  cargo          TINYINT NOT NULL,
  aptos          INT NOT NULL DEFAULT 0,
  comparecimento INT NOT NULL DEFAULT 0,
  votos_nominais INT NOT NULL DEFAULT 0,
  votos_legenda  INT NOT NULL DEFAULT 0,
  brancos        INT NOT NULL DEFAULT 0,
  nulos          INT NOT NULL DEFAULT 0,
  votos_cand     INT NOT NULL DEFAULT 0,
  votos_partido  INT NOT NULL DEFAULT 0,
  hash_bu        VARCHAR(100) NOT NULL DEFAULT '',
  recebido_em    VARCHAR(30) NOT NULL DEFAULT '',
  baixado_em     DATETIME NOT NULL,
  PRIMARY KEY (cargo, zona, secao),
  KEY k_mun (cd_municipio, cargo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS apuracao_municipios (
  cd_municipio   INT NOT NULL,
  nm_municipio   VARCHAR(120) NOT NULL DEFAULT '',
  cargo          TINYINT NOT NULL,
  votos_cand     INT NOT NULL DEFAULT 0,
  pct_validos    DECIMAL(6,2) NOT NULL DEFAULT 0,
  votos_validos  INT NOT NULL DEFAULT 0,
  comparecimento INT NOT NULL DEFAULT 0,
  eleitores      INT NOT NULL DEFAULT 0,
  secoes_total   INT NOT NULL DEFAULT 0,
  secoes_apur    INT NOT NULL DEFAULT 0,
  situacao       VARCHAR(30) NOT NULL DEFAULT '',
  atualizado_tse VARCHAR(30) NOT NULL DEFAULT '',
  baixado_em     DATETIME NOT NULL,
  PRIMARY KEY (cargo, cd_municipio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Locais de votacao (endereco, bairro e coordenadas) de Alagoas - arquivo "eleitorado_local_votacao_2026_AL.csv" do TSE.
-- Servem para colocar os votos por secao no mapa. Carregado por: php app/cli/apuracao_sync.php --locais
CREATE TABLE IF NOT EXISTS apuracao_locais (
  zona            INT NOT NULL,
  secao           INT NOT NULL,
  cd_municipio    INT NOT NULL,
  nm_municipio    VARCHAR(120) NOT NULL DEFAULT '',
  secao_principal INT NOT NULL DEFAULT -1,
  nr_local        INT NOT NULL DEFAULT 0,
  nm_local        VARCHAR(255) NOT NULL DEFAULT '',
  endereco        VARCHAR(255) NOT NULL DEFAULT '',
  bairro          VARCHAR(120) NOT NULL DEFAULT '',
  cep             VARCHAR(12)  NOT NULL DEFAULT '',
  lat             DECIMAL(10,7) NULL,
  lng             DECIMAL(10,7) NULL,
  qt_eleitores    INT NOT NULL DEFAULT 0,
  PRIMARY KEY (zona, secao),
  KEY k_loc (cd_municipio, zona, nr_local)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

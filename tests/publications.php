<?php

require_once __DIR__.'/../src/publications.php';

$path = tempnam(sys_get_temp_dir(), 'publication-test-');
try {
  file_put_contents($path, <<<'BIB'
@article{article,
  author = {Darne, Cl{\'e}ment G{\'e}rard Daniel and Quan, Changqin and Luo, Zhiwei},
  title = {Generating Synthetic Facial Expression Images Using {EmoStyle}},
  journal = {Applied Sciences}, shortjournal = {Appl. Sci.}, volume = {15}, number = {19}, pages = {10636}, year = {2025}
}
@inproceedings{conference,
  author = {Garc{\'i}a, {\'E}lodie and M{\"u}ller, Anne-Marie},
  title = {{GPU} Design \& Testing},
  venueacronym = {EX}, booktitle = {Example Proceedings}, pages = {10--17}, year = {2026},
  doi = {10.1234/example}, url = {https://example.org/paper}
}
@article{online, title = {Web edition}, url = {https://example.org/paper}}
BIB);

  $expected = <<<'HTML'
<ol>
<li class="publication-journal"><h3>Generating Synthetic Facial Expression Images Using EmoStyle</h3>
<p class="publication-authors"><strong>C. G. D. Darne</strong>, C. Quan, and Z. Luo</p>
<p class="publication-details"><em>Applied Sciences</em>, vol. 15, no. 19, p. 10636, 2025</p></li>
<li class="publication-conference"><h3><a href="https://doi.org/10.1234/example">GPU Design &amp; Testing</a></h3>
<p class="publication-authors">É. García and A.-M. Müller</p>
<p class="publication-details"><em>EX — Example Proceedings</em>, pp. 10–17, 2026</p></li>
<li class="publication-journal"><h3><a href="https://example.org/paper">Web edition</a></h3></li>
</ol>
HTML;
  $actual = publicationList($path);
  if ($actual !== $expected) {
    throw new RuntimeException("Unexpected publication list:\n".$actual);
  }

  file_put_contents($path, '@article{broken, title = {Missing brace}');
  try {
    publicationList($path);
    throw new LogicException('Expected incomplete BibTeX to fail.');
  } catch (RuntimeException $error) {
    if (!str_contains($error->getMessage(), basename($path)) || !str_contains($error->getMessage(), 'line')) {
      throw $error;
    }
  }
} finally {
  unlink($path);
}

echo "Publication citation checks passed.\n";

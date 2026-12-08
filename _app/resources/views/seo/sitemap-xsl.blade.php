<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" xmlns:sm="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" exclude-result-prefixes="sm xhtml image">
<xsl:output method="html" version="5.0" encoding="UTF-8" indent="yes"/>

<xsl:template match="/">
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<meta name="robots" content="noindex"/>
<title>{{ $labels['title'] }}</title>
<link rel="stylesheet" href="/sitemap.css"/>
</head>
<body>
<main class="sitemap">
<h1>{{ $labels['title'] }}</h1>
<xsl:choose>
<xsl:when test="sm:sitemapindex">
<p>{{ $labels['intro_index'] }} <strong><xsl:value-of select="count(sm:sitemapindex/sm:sitemap)"/></strong></p>
<table>
<thead><tr><th scope="col">{{ $labels['file'] }}</th><th scope="col">{{ $labels['updated'] }}</th></tr></thead>
<tbody>
<xsl:for-each select="sm:sitemapindex/sm:sitemap">
<tr>
<td><a href="{sm:loc}"><xsl:value-of select="sm:loc"/></a></td>
<td><xsl:if test="sm:lastmod"><time datetime="{sm:lastmod}"><xsl:value-of select="concat(substring(sm:lastmod, 1, 10), ' ', substring(sm:lastmod, 12, 5))"/></time></xsl:if></td>
</tr>
</xsl:for-each>
</tbody>
</table>
</xsl:when>
<xsl:otherwise>
<p>{{ $labels['intro_urlset'] }} <strong><xsl:value-of select="count(sm:urlset/sm:url)"/></strong></p>
<table>
<thead><tr><th scope="col">{{ $labels['address'] }}</th><th scope="col">{{ $labels['updated'] }}</th><th scope="col">{{ $labels['languages'] }}</th></tr></thead>
<tbody>
<xsl:for-each select="sm:urlset/sm:url">
<tr>
<td><a href="{sm:loc}"><xsl:value-of select="sm:loc"/></a></td>
<td><xsl:if test="sm:lastmod"><time datetime="{sm:lastmod}"><xsl:value-of select="concat(substring(sm:lastmod, 1, 10), ' ', substring(sm:lastmod, 12, 5))"/></time></xsl:if></td>
<td class="langs"><xsl:for-each select="xhtml:link"><a href="{@href}"><xsl:value-of select="@hreflang"/></a><xsl:text> </xsl:text></xsl:for-each></td>
</tr>
</xsl:for-each>
</tbody>
</table>
</xsl:otherwise>
</xsl:choose>
</main>
</body>
</html>
</xsl:template>
</xsl:stylesheet>

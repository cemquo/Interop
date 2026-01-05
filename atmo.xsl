<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
  <xsl:output method="html" encoding="UTF-8"/>

  <xsl:template match="/">
    <xsl:variable name="today" select="/atmo/today"/>
    
    <xsl:variable name="today_feature" select="/atmo/features/feature[date_ech = $today]"/>
    
    <xsl:variable name="selected_feature" select="$today_feature[1] | /atmo/features/feature[1][not($today_feature)]"/>
    
    <xsl:if test="$selected_feature">
      <section class="section air-quality-section">
        <div>
          <xsl:attribute name="class">
            <xsl:text>air-card </xsl:text>
            <xsl:choose>
              <xsl:when test="$selected_feature/code_qual &lt;= 2">aq-good</xsl:when>
              <xsl:when test="$selected_feature/code_qual &lt;= 4">aq-moderate</xsl:when>
              <xsl:when test="$selected_feature/code_qual &lt;= 6">aq-poor</xsl:when>
              <xsl:otherwise>aq-extreme</xsl:otherwise>
            </xsl:choose>
          </xsl:attribute>
          <xsl:attribute name="style">
            <xsl:text>border-left-color: </xsl:text>
            <xsl:value-of select="$selected_feature/coul_qual"/>
          </xsl:attribute>
          
          <div class="air-info">
            <h2>Qualité de l'Air - <xsl:value-of select="$selected_feature/lib_qual"/></h2>
            <p>
              Indice Atmo : <strong><xsl:value-of select="$selected_feature/code_qual"/></strong>
              <xsl:text> • Nancy, le </xsl:text>
              <xsl:value-of select="$selected_feature/date_formatted"/>
            </p>
          </div>
          
          <div class="air-badge">
            <xsl:attribute name="style">
              <xsl:text>color: </xsl:text>
              <xsl:value-of select="$selected_feature/coul_qual"/>
              <xsl:text>; border-color: </xsl:text>
              <xsl:value-of select="$selected_feature/coul_qual"/>
            </xsl:attribute>
            <xsl:value-of select="$selected_feature/code_qual"/>
          </div>
        </div>
      </section>
    </xsl:if>
  </xsl:template>

</xsl:stylesheet>

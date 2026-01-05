<?xml version='1.0' encoding="UTF-8" ?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
    <xsl:output method="html" encoding="UTF-8" indent="yes"/>
    <xsl:strip-space elements="*"/>

    <xsl:template match="/previsions">
        <xsl:variable name="date-du-jour" select="substring(echeance[1]/@timestamp, 1, 10)"/>
        <section class="weather-forecast">
            <h2>Météo du <xsl:value-of select="$date-du-jour"/></h2>
            
            <div class="forecast-grid">
                <xsl:apply-templates select="echeance[@hour = '6' or @hour = '12' or @hour = '18']"/>
            </div>
        </section>
    </xsl:template>

    <xsl:template match="echeance">
        <article class="forecast-card">
            <div class="card-time"><xsl:value-of select="@hour"/>h</div>
            
            <div class="card-temp">
                <xsl:value-of select="format-number(temperature/level[@val='2m'] - 273.15, '0')"/>°C
            </div>
            
            <div class="card-details">
                <xsl:if test="pluie > 0">
                    <span class="detail-item" title="Pluie">
                        🌧️ <xsl:value-of select="pluie"/> <small>mm</small>
                    </span>
                </xsl:if>
                
                <xsl:if test="risque_neige = 'oui'">
                    <span class="detail-item" title="Risque de neige">❄️</span>
                </xsl:if>
                
                <xsl:if test="vent_rafales/level[@val='10m'] > 10">
                    <span class="detail-item" title="Vent">
                        💨 <xsl:value-of select="format-number(vent_rafales/level[@val='10m'], '0')"/> <small>m/s</small>
                    </span>
                </xsl:if>
            </div>
        </article>
    </xsl:template>

</xsl:stylesheet>

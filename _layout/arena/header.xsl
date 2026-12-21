<?xml version="1.0"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:output method="html" doctype-system="http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd" doctype-public="-//W3C//DTD XHTML 1.0 Transitional//EN"/>

<xsl:template name="arenareport-header">

	<xsl:param name="teamSize">2</xsl:param>
	<xsl:param name="docHeader" />
	<xsl:param name="whichPage" />

	<div class="arenareport-header-single">
		<div class="arenareport-moldingleft-s">
			<div class="reldiv">
				<div class="arenareport-moldingleft-s-flash">
					<div style="width:72px;height:72px;margin:3px;box-sizing:border-box;background-color:#{substring($docHeader/emblem/@background,3)};border:3px solid #{substring($docHeader/emblem/@borderColor,3)};border-radius:6px;"><div style="width:100%;height:100%;background-color:#{substring($docHeader/emblem/@iconColor,3)};-webkit-mask-image:url(images/icons/team/pvp-banner-emblem-{$docHeader/emblem/@iconStyle}.png);-webkit-mask-size:contain;-webkit-mask-repeat:no-repeat;-webkit-mask-position:center;mask-image:url(images/icons/team/pvp-banner-emblem-{$docHeader/emblem/@iconStyle}.png);mask-size:contain;mask-repeat:no-repeat;mask-position:center;"></div></div>
				</div>
				<div class="arenareport-moldingleft-name">
					<div class="reldiv">
						<div class="teamnameshadow"><xsl:value-of select="$docHeader/@name"/>
                        <span style="font-family:Arial, Helvetica, sans-serif;"><xsl:choose>
                        	<xsl:when test="$teamSize = '5'">
                            &lt;5v5&gt;
                            </xsl:when>
                            <xsl:when test="$teamSize = '3'">
                            &lt;3v3&gt;
                            </xsl:when>
                            <xsl:otherwise>
                            &lt;2v2&gt;
                            </xsl:otherwise>
                        </xsl:choose></span>
                        
                        </div>
						<div class="teamnamehighlight"><a class="teamnamehighlight" href="team-info.xml?{$docHeader/@url}"><xsl:value-of select="$docHeader/@name"/>
                        <span style="font-family:Arial, Helvetica, sans-serif; display: inline;"><xsl:choose>
                        	<xsl:when test="$teamSize = '5'">
                            &lt;5v5&gt;
                            </xsl:when>
                            <xsl:when test="$teamSize = '3'">
                            &lt;3v3&gt;
                            </xsl:when>
                            <xsl:otherwise>
                            &lt;2v2&gt;
                            </xsl:otherwise>
                        </xsl:choose></span>
                        
                        </a></div>		
					</div>
				</div>
				
				<xsl:call-template name="teamSubInfo">
					<xsl:with-param name="docHeader" select="$docHeader" />	
					<xsl:with-param name="whichPage" select="$whichPage" />	
				</xsl:call-template>
				
			</div> 
		</div>		
	</div>  
</xsl:template>


<xsl:template name="teamSubInfo">

	<xsl:param name="docHeader" />
	<xsl:param name="whichPage" />
		
	<div class="arenareport-moldingleft-info">	
		<xsl:choose>
			<xsl:when test="$whichPage = 'team'">		
				<div style="float: left; margin: 10px 0 0 -25px">
					<!-- ahref around the whole block so the entire thing is clickable -->			
					<a class="smFrame staticTip" href="{$regionForumsURL}board.html?sid=1&amp;forumName={$docHeader/@realm}" onmouseover="setTipText('{$loc/strs/unsorted/str[@id='armory.forum.link.realm']}');" onclick="window.open(this.href);return false;">
						<xsl:if test="not($region = 'US' or $region = 'EU')">
							<xsl:attribute name="href">javascript:void(0)</xsl:attribute>
							<xsl:attribute name="class">smFrame</xsl:attribute>
							<xsl:attribute name="onmouseover"></xsl:attribute>						
						</xsl:if>
						<div><xsl:value-of select="$docHeader/@realm" /></div>
						<img src="images/icon-header-realm.gif" />
					</a>
					<a class="smFrame staticTip" style="margin-left: -20px;" href="{$regionForumsURL}board.html?sid=1&amp;forumName={$docHeader/@battleGroup}" onmouseover="setTipText('{$loc/strs/unsorted/str[@id='armory.forum.link.battleGroup']}');" onclick="window.open(this.href);return false;">
						<xsl:if test="not($region = 'US' or $region = 'EU')">
							<xsl:attribute name="href">javascript:void(0)</xsl:attribute>
							<xsl:attribute name="class">smFrame</xsl:attribute>
							<xsl:attribute name="onmouseover"></xsl:attribute>						
						</xsl:if>
						<div><xsl:value-of select="$docHeader/@battleGroup" /></div>
						<img src="images/icon-header-battlegroup.gif" />
					</a>	
				</div>
			</xsl:when>
			<xsl:otherwise>
				<div style="float: left;">
					<div class="reldiv">
						<div style="position: absolute; top:-1px;">						
							<div class="team-members"><xsl:value-of select="$loc/strs/arena/str[@id='team-members']"/>
								<xsl:for-each select="members/character">
									<a href="character-sheet.xml?{@charUrl}"><xsl:value-of select="@name"/></a><xsl:if test="position() != last()">, </xsl:if>
								</xsl:for-each>
							</div>	
						</div>
					</div>
				</div>
			</xsl:otherwise>	
		</xsl:choose>	
	</div>
</xsl:template>


</xsl:stylesheet>
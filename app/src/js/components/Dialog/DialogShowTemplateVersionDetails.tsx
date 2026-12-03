// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import { Dialog, DialogProps, Optional } from "@arteneo/forge";
import React from "react";
import DisplaySurface from "~app/components/Common/DisplaySurface";
import TemplateVersionDisplay from "~app/components/Details/Template/TemplateVersionDisplay";
import { TemplateVersionInterface } from "~app/entities/TemplateVersion/definitions";

interface DialogShowTemplateVersionDetailsProps extends Optional<DialogProps, "children" | "title"> {
    templateVersion: TemplateVersionInterface;
}

const DialogShowTemplateVersionDetails = ({
    title = "templateDetails.dialogTitle",
    dialogProps = {
        maxWidth: "md",
    },
    onClose,
    templateVersion,
    ...props
}: DialogShowTemplateVersionDetailsProps) => {
    const productionTemplateVersion = templateVersion?.type === "production";

    return (
        <Dialog
            {...{
                children: (
                    <DisplaySurface
                        {...{
                            title: productionTemplateVersion
                                ? "templateDetails.productionTemplate.title"
                                : "templateDetails.stagingTemplate.title",
                            titleVariables: { representation: templateVersion.representation },
                            chipLabel: productionTemplateVersion
                                ? "templateDetails.productionTemplate.chip"
                                : "templateDetails.stagingTemplate.chip",
                        }}
                    >
                        <TemplateVersionDisplay {...{ templateVersion: templateVersion, showActions: false }} />
                    </DisplaySurface>
                ),

                title,
                dialogProps,
                onClose,
                ...props,
            }}
        />
    );
};

export default DialogShowTemplateVersionDetails;
export { DialogShowTemplateVersionDetailsProps };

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

import { FieldsInterface, Form, useHandleCatch, useLoader } from "@arteneo/forge";
import { RouterOutlined } from "@mui/icons-material";
import axios, { AxiosResponse } from "axios";
import { FormikValues } from "formik";
import React from "react";
import { useNavigate, useParams } from "react-router";
import Surface from "~app/components/Common/Surface";
import SurfaceTitle, { SurfaceTitleProps } from "~app/components/Common/SurfaceTitle";
import { type CommunicationProcedureRequirements } from "~app/entities/DeviceType/definitions";
import composeGetFields, { getIsEnableField } from "~app/entities/DeviceType/fields";
import {
    hasNoneCommunicationProcedure,
    processDeviceTypeCertificateTypesInitialValues,
} from "~app/entities/DeviceType/utilities";
import DeviceTypeDetailsFieldset from "~app/fieldsets/DeviceTypeDetailsFieldset";

const DeviceTypeDetails = () => {
    const navigate = useNavigate();
    const { id } = useParams();
    const handleCatch = useHandleCatch();
    const { showLoader, hideLoader } = useLoader();

    const [requirements, setRequirements] = React.useState<undefined | CommunicationProcedureRequirements>(undefined);
    const [initialValues, setInitialValues] = React.useState<undefined | FormikValues>(undefined);

    React.useEffect(() => load(), [id]);

    const load = () => {
        if (!id) {
            return;
        }
        showLoader();

        axios
            .get("/devicetype/" + id)
            .then((response) => {
                setInitialValues(response.data);

                axios
                    .get("/devicetype/communication/procedure/requirements/" + response.data?.communicationProcedure)
                    .then((response) => {
                        setRequirements(response.data);
                        hideLoader();
                    })
                    .catch((error) => {
                        hideLoader();
                        handleCatch(error);
                    });
            })
            .catch((error) => {
                hideLoader();
                handleCatch(error);
            });
    };

    let content = null;

    if (typeof requirements !== "undefined" && typeof initialValues !== "undefined") {
        const getFields = composeGetFields(requirements, id);
        const fields = getFields();

        content = (
            <Form
                {...{
                    initialValues: initialValues,
                    endpoint: "/devicetype/" + id,
                    children: (
                        <DeviceTypeDetailsFieldset
                            {...{
                                disableAll: true,
                                fields,
                                enableConfigMinRsrp: getIsEnableField(requirements, "hasConfig"),
                                enableFirmwareMinRsrp: getIsEnableField(requirements, "hasFirmware"),
                                noCommunicationFields: hasNoneCommunicationProcedure(
                                    initialValues?.communicationProcedure,
                                ),
                                backButtonProps: { onClick: () => navigate(-1) },
                            }}
                        />
                    ),
                    processInitialValues: (
                        fields: FieldsInterface,
                        initialValues?: FormikValues,
                        response?: AxiosResponse,
                    ) => processDeviceTypeCertificateTypesInitialValues(fields, requirements, initialValues, response),
                    onSubmitSuccess: () => {
                        navigate("/configuration/devicetype/list");
                    },
                    fields,
                }}
            />
        );
    }

    const titleProps: SurfaceTitleProps = {
        title: "route.title.configuration.deviceType",
        titleTo: "/configuration/devicetype/list",
        subtitle: "...",
        disableSubtitleTranslate: true,
        hint: "route.hint.details",
        icon: <RouterOutlined />,
    };

    if (typeof initialValues !== "undefined") {
        titleProps.subtitle = initialValues.representation;
    }

    return (
        <>
            <SurfaceTitle {...titleProps} />
            <Surface>{content}</Surface>
        </>
    );
};

export default DeviceTypeDetails;
export { CommunicationProcedureRequirements };
